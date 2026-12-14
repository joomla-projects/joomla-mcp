<?php

/**
 * Joomla! Content Management System
 *
 * @copyright  (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper;

use Joomla\CMS\MCP\Tool\ToolInterface;
use Joomla\CMS\MCP\Tool\ToolResult;
use Joomla\CMS\User\User;
use Joomla\CMS\WebService\Operation\OperationDefinition;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Dispatcher\WebserviceDispatcher;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\OperationArgumentMapper;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\OperationResult;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\OperationResultMapper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Generic MCP tool backed by a canonical Joomla web service operation.
 *
 * @since  __DEPLOY_VERSION__
 */
final class WebserviceTool implements ToolInterface
{
    public function __construct(
        private readonly OperationDefinition $operation,
        private readonly WebserviceDispatcher $dispatcher,
        private readonly OperationArgumentMapper $argumentMapper = new OperationArgumentMapper(),
        private readonly OperationResultMapper $resultMapper = new OperationResultMapper(),
    ) {
    }

    public function getName(): string
    {
        return $this->operation->operationId;
    }

    public function getSchema(): array
    {
        $schema = [
            'title'       => $this->operation->title,
            'description' => $this->operation->description,
            'inputSchema' => $this->operation->inputSchema,
            'annotations' => $this->operation->annotations,
        ];

        if ($this->operation->outputSchema !== null) {
            $schema['outputSchema'] = $this->isCollection()
                ? $this->collectionSchema($this->operation->outputSchema)
                : $this->operation->outputSchema;
        }

        return $schema;
    }

    /**
     * Applies the rules of the backend: every use of a component needs access to it, and writing needs the action
     * on the component as well. The controller still decides about the single record when the tool runs.
     *
     * @since  __DEPLOY_VERSION__
     */
    public function isAuthorised(User $user): bool
    {
        // A controller that serves several components is offered when the user may use it for at least one of them.
        $components = $this->operation->acl['contextComponents'] ?? [$this->operation->acl['component'] ?? null];

        foreach ($components as $component) {
            if ($component !== null && $this->isAuthorisedFor($user, $component)) {
                return true;
            }
        }

        return false;
    }

    private function isAuthorisedFor(User $user, string $component): bool
    {
        if (!$user->authorise('core.manage', $component)) {
            return false;
        }

        return match ($action = $this->operation->acl['action'] ?? null) {
            null          => true,
            'core.create' => $user->authorise($action, $component)
                || $user->getAuthorisedCategories($component, $action) !== [],
            'core.edit' => $user->authorise($action, $component) || $user->authorise('core.edit.own', $component),
            default     => $user->authorise($action, $component),
        };
    }

    public function execute(array $params): ToolResult
    {
        try {
            $result = $this->resultMapper->map(
                $this->operation,
                $this->dispatcher->dispatch($this->operation, $this->argumentMapper->map($this->operation, $params)),
            );

            $structured = $this->structuredContent($result);
            $text       = $this->formatBody($structured ?? $result->body, $result->statusCode);

            if (!$result->isSuccessful()) {
                return ToolResult::error($text);
            }

            return $structured !== null
                ? ToolResult::structured($structured, $text)
                : ToolResult::text($text);
        } catch (\Throwable $exception) {
            return ToolResult::error(
                \sprintf(
                    '%s could not be executed: %s',
                    $this->operation->operationId,
                    $exception->getMessage(),
                ),
            );
        }
    }

    /**
     * Reports whether the operation yields a collection rather than a single resource.
     *
     * @since  __DEPLOY_VERSION__
     */
    private function isCollection(): bool
    {
        return ($this->operation->outputSchema['type'] ?? null) === 'array';
    }

    /**
     * Wraps a collection schema in the object MCP requires at the top level of an output schema.
     *
     * The operation keeps describing a list as an array, which is what the REST response and the OpenAPI document
     * state. Only the MCP projection needs the object, so the rows are reported under `items`.
     *
     * @param array<string, mixed> $schema
     *
     * @return array<string, mixed>
     *
     * @since  __DEPLOY_VERSION__
     */
    private function collectionSchema(array $schema): array
    {
        return [
            'type'       => 'object',
            'properties' => [
                'items' => $schema,
                'meta'  => [
                    'type'                 => 'object',
                    'description'          => 'Paging information of the list, such as total-pages.',
                    'additionalProperties' => true,
                ],
            ],
            'required' => ['items'],
        ];
    }

    /**
     * Builds the structured result, which must match the schema reported by getSchema().
     *
     * @return array<string, mixed>|null
     *
     * @since  __DEPLOY_VERSION__
     */
    private function structuredContent(OperationResult $result): ?array
    {
        if (!$result->isSuccessful() || !\is_array($result->body)) {
            return null;
        }

        if (!$this->isCollection()) {
            return $result->body;
        }

        return ['items' => $result->body] + ($result->meta !== null ? ['meta' => $result->meta] : []);
    }

    private function formatBody(mixed $body, int $statusCode): string
    {
        if ($body === null || $body === '') {
            return \sprintf('%s completed with HTTP status %d.', $this->operation->operationId, $statusCode);
        }

        if (\is_string($body)) {
            return $body;
        }

        $encoded = json_encode($body, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        return $encoded === false
            ? \sprintf('%s returned an unserialisable response.', $this->operation->operationId)
            : $encoded;
    }
}
