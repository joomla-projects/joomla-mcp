<?php

/**
 * @package     Joomla.Plugin
 * @subpackage  MCP.joomla
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation;

use Joomla\CMS\WebService\Operation\OperationDefinition;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Merges the operations of a controller that differ in their context only into one.
 *
 * The API has a route for each context, such as the categories of each extension. As tools these would be the same
 * tool many times over, so here the context becomes a required argument that takes the values the routes provide.
 *
 * @since  __DEPLOY_VERSION__
 */
final class ContextMerger
{
    /**
     * @param OperationDefinition[] $operations
     *
     * @return list<OperationDefinition> One operation for each name, in the order the names first appear.
     *
     * @since  __DEPLOY_VERSION__
     */
    public function merge(array $operations): array
    {
        $groups = [];

        foreach ($operations as $operation) {
            $groups[$operation->name][] = $operation;
        }

        return array_values(array_map(fn (array $group): OperationDefinition => $this->mergeGroup($group), $groups));
    }

    /**
     * @param non-empty-list<OperationDefinition> $operations Operations that share their name
     *
     * @since  __DEPLOY_VERSION__
     */
    private function mergeGroup(array $operations): OperationDefinition
    {
        $first = $operations[0];

        if ($first->context === []) {
            return $first;
        }

        $inputSchema    = $first->inputSchema;
        $pathParameters = $first->pathParameters;
        $acl            = $first->acl;
        $properties     = [];
        $components     = [];

        foreach ($first->contextParameters as $name => $parameter) {
            $values = [];

            foreach ($operations as $operation) {
                if (!\in_array($operation->context[$name], $values, true)) {
                    $values[] = $operation->context[$name];
                }
            }

            $schema            = $parameter->getSchema($values);
            $properties[$name] = $schema;

            // The value travels like a path parameter: the dispatcher puts it into the request where the route
            // default would have been.
            $pathParameters[$name] = ['argument' => $name, 'schema' => $schema];
            $components            = [...$components, ...$parameter->getComponents($values)];
        }

        if ($components !== []) {
            $acl['contextComponents'] = array_values(array_unique($components));
        }

        $inputSchema['properties'] = $properties + ($inputSchema['properties'] ?? []);
        $inputSchema['required']   = array_values(array_unique(
            [...array_keys($properties), ...($inputSchema['required'] ?? [])],
        ));

        return new OperationDefinition(...array_merge(get_object_vars($first), [
            'operationId'    => $first->name,
            'inputSchema'    => $inputSchema,
            'pathParameters' => $pathParameters,
            'acl'            => $acl,
            'context'        => [],
        ]));
    }
}
