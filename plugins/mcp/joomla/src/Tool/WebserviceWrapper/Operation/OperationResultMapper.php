<?php

/**
 * Joomla! Content Management System
 *
 * @copyright  (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation;

use Joomla\CMS\WebService\Definition\Resource\ResourceHydrator;
use Joomla\CMS\WebService\Definition\Resource\ResourceNormaliser;
use Joomla\CMS\WebService\Operation\OperationDefinition;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Converts the raw JSON:API result of the web service dispatcher into the resources an operation's output schema
 * declares. This is the counterpart of the OperationArgumentMapper.
 *
 * A document is unpacked into flat rows, which are then run through the resource definition the schema was generated
 * from. Schema and output therefore follow the same rules for hidden properties, dates and nested objects.
 *
 * @since  __DEPLOY_VERSION__
 */
final class OperationResultMapper
{
    public function __construct(
        private readonly ResourceHydrator $hydrator = new ResourceHydrator(),
        private readonly ResourceNormaliser $normaliser = new ResourceNormaliser(),
    ) {
    }

    /**
     * @param array<string, string|int> $context The context the operation was called with, such as the extension of
     *                                           categories. Every record that is reported belongs to it, also where
     *                                           the web service does not say so, as in a list.
     *
     * @since  __DEPLOY_VERSION__
     */
    public function map(OperationDefinition $operation, OperationResult $result, array $context = []): OperationResult
    {
        // Only a successful response carries a JSON:API document to unpack. An error response carries an error body
        // whose message must survive verbatim, so it is passed through untouched.
        if (
            !$result->isSuccessful()
            || !\is_array($result->body)
            || !\is_array($result->body['data'] ?? null)
        ) {
            return $result;
        }

        $data = $result->body['data'];
        $row  = fn (array $resource): array => $this->project($operation, $this->flatten($resource) + $context);
        $body = array_is_list($data) ? array_map($row, $data) : $row($data);
        $meta = \is_array($result->body['meta'] ?? null) && $result->body['meta'] !== [] ? $result->body['meta'] : null;

        return new OperationResult($result->statusCode, $body, $meta);
    }

    /**
     * Runs a flat row through the operation's resource definition, if the operation returns a resource.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private function project(OperationDefinition $operation, array $row): array
    {
        if ($operation->resourceClass === null || $operation->responseType === null) {
            return $row;
        }

        return $this->normaliser->normalise(
            $this->hydrator->hydrate($operation->resourceClass, $row, $operation->responseType),
            $operation->responseType,
        );
    }

    /**
     * Merges the attributes, the identifier and the relationships of a JSON:API resource into one flat row. A
     * relationship such as the category of an article is not an attribute, so it is only taken over when no attribute
     * of the same name exists.
     *
     * @param array<string, mixed> $resource
     *
     * @return array<string, mixed>
     */
    private function flatten(array $resource): array
    {
        $row = \is_array($resource['attributes'] ?? null) ? $resource['attributes'] : [];

        if (\array_key_exists('id', $resource) && !\array_key_exists('id', $row)) {
            $row['id'] = $resource['id'];
        }

        foreach (\is_array($resource['relationships'] ?? null) ? $resource['relationships'] : [] as $name => $relationship) {
            if (!\is_array($relationship) || !\array_key_exists('data', $relationship) || \array_key_exists($name, $row)) {
                continue;
            }

            $row[$name] = $relationship['data'];
        }

        return $row;
    }
}
