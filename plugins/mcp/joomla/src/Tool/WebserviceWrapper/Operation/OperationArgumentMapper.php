<?php

/**
 * @package     Joomla.Platform
 * @subpackage  WebService
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation;

use Joomla\CMS\WebService\Operation\OperationDefinition;
use Joomla\CMS\WebService\Operation\OperationType;

/**
 * Maps canonical MCP-style arguments to REST path, query and request-body input.
 *
 * @since  __DEPLOY_VERSION__
 */
final class OperationArgumentMapper
{
    /**
     * @param array<string, mixed> $arguments
     *
     * @since  __DEPLOY_VERSION__
     */
    public function map(OperationDefinition $operation, array $arguments): OperationInput
    {
        $path     = [];
        $query    = [];
        $body     = [];
        $consumed = [];

        foreach ($operation->pathParameters as $transportName => $parameter) {
            $argumentName = $parameter['argument'] ?? $transportName;

            // A path parameter says which record or which context is meant; there is no operation that can do without.
            if (!\array_key_exists($argumentName, $arguments)) {
                throw new \InvalidArgumentException(\sprintf('Argument %s is required.', $argumentName));
            }

            $allowed = $parameter['schema']['enum'] ?? null;

            // A context value no route provides must not get through to the controller.
            if (\is_array($allowed) && !\in_array($arguments[$argumentName], $allowed, true)) {
                throw new \InvalidArgumentException(
                    \sprintf('Argument %s must be one of: %s.', $argumentName, implode(', ', $allowed)),
                );
            }

            $path[$transportName]    = $arguments[$argumentName];
            $consumed[$argumentName] = true;
        }

        foreach ($operation->queryParameters as $transportName => $parameter) {
            $argumentName = $parameter['argument'] ?? $transportName;

            if (\array_key_exists($argumentName, $arguments)) {
                $this->setNested(
                    $query,
                    $transportName,
                    $this->transportValue($arguments[$argumentName], $parameter['schema'] ?? [], $argumentName),
                );
                $consumed[$argumentName] = true;
            }
        }

        // A create sends every field, defaulting the ones the caller omitted, the way the administrator form does; a
        // partial update sends only what the caller supplied.
        $applyDefaults = $operation->requestType === OperationType::CREATE;

        foreach ($operation->requestBodySchema['properties'] ?? [] as $name => $schema) {
            // The web service may accept a field under another key than the definition names it
            $key = $operation->requestBodyNames[$name] ?? $name;

            if (\array_key_exists($name, $arguments)) {
                $body[$key]      = $this->transportValue($arguments[$name], $schema, $name);
                $consumed[$name] = true;
                continue;
            }

            if ($applyDefaults && \array_key_exists('default', $schema)) {
                $body[$key] = $schema['default'];
            }
        }

        // When the resource allows additional properties, forward the ones the caller supplied that no declared
        // parameter consumed, so custom fields reach the model the way the webservices accept them.
        if (($operation->requestBodySchema['additionalProperties'] ?? false) === true) {
            foreach ($arguments as $name => $value) {
                if (!isset($consumed[$name])) {
                    $body[$name] = $value;
                }
            }
        }

        return new OperationInput($path, $query, $body);
    }

    /**
     * Stores a value under a query parameter name, resolving a bracketed name such as "filter[published]" into nested
     * arrays, which is the shape Joomla's input expects.
     *
     * @param array<string, mixed> $target
     *
     * @since  __DEPLOY_VERSION__
     */
    private function setNested(array &$target, string $name, mixed $value): void
    {
        if (preg_match('/^([^\[]+)((?:\[[^\]]+\])+)$/', $name, $matches) !== 1) {
            $target[$name] = $value;

            return;
        }

        preg_match_all('/\[([^\]]+)\]/', $matches[2], $segments);

        $cursor = &$target[$matches[1]];

        foreach ($segments[1] as $index => $segment) {
            if ($index === array_key_last($segments[1])) {
                $cursor[$segment] = $value;
                break;
            }

            $cursor[$segment] ??= [];
            $cursor             = &$cursor[$segment];
        }

        unset($cursor);
    }

    /**
     * Converts a contract value to the representation the established Joomla transport expects.
     *
     * @param array<string, mixed> $schema
     *
     * @since  __DEPLOY_VERSION__
     */
    private function transportValue(mixed $value, array $schema, string $argumentName): mixed
    {
        if (($schema['format'] ?? null) !== 'date-time' || $value === null || $value === '') {
            return $value;
        }

        return $this->sqlDateTime($value, $argumentName);
    }

    /**
     * Formats a date-time argument the way Joomla stores it: UTC, without an offset. A value carrying an explicit
     * offset is converted; a value without one is read as UTC. The database truncates an RFC 3339 string to a warning
     * and a silently wrong comparison rather than an error, so the offset has to be resolved here.
     *
     * @throws \InvalidArgumentException  If the argument is not a usable date-time value.
     *
     * @since  __DEPLOY_VERSION__
     */
    private function sqlDateTime(mixed $value, string $argumentName): string
    {
        if ($value instanceof \DateTimeInterface) {
            $date = \DateTimeImmutable::createFromInterface($value);
        } elseif (\is_string($value)) {
            try {
                $date = new \DateTimeImmutable($value, new \DateTimeZone('UTC'));
            } catch (\Exception $e) {
                throw new \InvalidArgumentException(
                    \sprintf('Argument %s is not a valid date-time value.', $argumentName),
                    0,
                    $e,
                );
            }
        } else {
            throw new \InvalidArgumentException(
                \sprintf('Argument %s must be a date-time string.', $argumentName),
            );
        }

        return $date->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}
