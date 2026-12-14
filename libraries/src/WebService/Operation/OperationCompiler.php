<?php

/**
 * @package     Joomla.Platform
 * @subpackage  WebService
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\CMS\WebService\Operation;

use Doctrine\Inflector\InflectorFactory;
use Joomla\CMS\WebService\Definition\Resource\Schema\SchemaFactory;
use Joomla\CMS\WebService\Operation\Attribute\ResourceOperations;

/**
 * Compiles convention-derived CRUD operations from an attributed Joomla API controller.
 *
 * @since  __DEPLOY_VERSION__
 */
final class OperationCompiler
{
    public function __construct(private readonly SchemaFactory $schemaFactory = new SchemaFactory())
    {
    }

    /**
     * @param class-string $controllerClass
     *
     * @return list<OperationDefinition>
     *
     * @since  __DEPLOY_VERSION__
     */
    public function compile(string $controllerClass): array
    {
        $reflection = new \ReflectionClass($controllerClass);
        $attributes = $reflection->getAttributes(ResourceOperations::class);

        if ($attributes === []) {
            return [];
        }

        /** @var ResourceOperations $configuration */
        $configuration = $attributes[0]->newInstance();
        $convention    = $this->deriveConvention($reflection, $configuration);
        $resourceClass = $convention['resourceClass'];
        $queryClass    = $convention['queryClass'];
        $basePath      = $convention['basePath'];
        $controller    = $convention['controller'];
        $prefix        = $convention['operationPrefix'];
        $component     = $convention['component'];
        $tag           = ucfirst($convention['collection']);

        $readSchema   = $this->schemaFactory->create($resourceClass, OperationType::READ);
        $listSchema   = $this->schemaFactory->create($resourceClass, OperationType::LIST);
        $createSchema = $this->schemaFactory->create($resourceClass, OperationType::CREATE);
        $updateSchema = $this->schemaFactory->create($resourceClass, OperationType::UPDATE);
        $querySchema  = class_exists($queryClass)
            ? $this->schemaFactory->create($queryClass)
            : $this->emptyObjectSchema();
        // Pagination is a framework concern the API controller reads for every list endpoint, so it is added here for
        // every resource rather than declared on each query DTO.
        $listQuerySchema = $this->withPagination($querySchema);
        $idSchema        = ['type' => 'integer', 'minimum' => 1, 'description' => 'The resource identifier.'];

        return [
            new OperationDefinition(
                operationId: $prefix . '.list',
                method: 'GET',
                path: $basePath,
                controller: $controller,
                task: 'displayList',
                title: 'List ' . $convention['collection'],
                description: 'Returns a filtered list of ' . $convention['collection'] . '.',
                inputSchema: $listQuerySchema,
                outputSchema: ['type' => 'array', 'items' => $listSchema],
                queryParameters: $this->queryParameters($listQuerySchema),
                acl: ['component' => $component],
                annotations: $this->annotations('GET'),
                exposeToMcp: $configuration->exposeToMcp,
                public: $configuration->publicGets,
                tags: [$tag],
                resourceClass: $resourceClass,
                responseType: OperationType::LIST,
            ),
            new OperationDefinition(
                operationId: $prefix . '.get',
                method: 'GET',
                path: $basePath . '/:id',
                controller: $controller,
                task: 'displayItem',
                title: 'Get ' . $convention['resource'],
                description: 'Returns one ' . $convention['resource'] . ' by identifier.',
                inputSchema: $this->objectSchema(['id' => $idSchema], ['id']),
                outputSchema: $readSchema,
                pathParameters: ['id' => $this->parameter('id', $idSchema)],
                acl: ['component' => $component],
                annotations: $this->annotations('GET'),
                exposeToMcp: $configuration->exposeToMcp,
                public: $configuration->publicGets,
                tags: [$tag],
                resourceClass: $resourceClass,
                responseType: OperationType::READ,
            ),
            new OperationDefinition(
                operationId: $prefix . '.create',
                method: 'POST',
                path: $basePath,
                controller: $controller,
                task: 'add',
                title: 'Create ' . $convention['resource'],
                description: 'Creates a new ' . $convention['resource'] . '.',
                inputSchema: $createSchema,
                outputSchema: $readSchema,
                requestBodySchema: $createSchema,
                acl: ['component' => $component, 'action' => 'core.create'],
                annotations: $this->annotations('POST'),
                exposeToMcp: $configuration->exposeToMcp,
                successStatus: 201,
                tags: [$tag],
                resourceClass: $resourceClass,
                responseType: OperationType::READ,
            ),
            new OperationDefinition(
                operationId: $prefix . '.update',
                method: 'PATCH',
                path: $basePath . '/:id',
                controller: $controller,
                task: 'edit',
                title: 'Update ' . $convention['resource'],
                description: 'Updates selected properties of an existing ' . $convention['resource'] . '.',
                inputSchema: $this->mergeInputSchemas($idSchema, $updateSchema),
                outputSchema: $readSchema,
                requestBodySchema: $updateSchema,
                pathParameters: ['id' => $this->parameter('id', $idSchema)],
                acl: ['component' => $component, 'action' => 'core.edit', 'resourceParameter' => 'id'],
                annotations: $this->annotations('PATCH'),
                exposeToMcp: $configuration->exposeToMcp,
                tags: [$tag],
                resourceClass: $resourceClass,
                responseType: OperationType::READ,
            ),
            new OperationDefinition(
                operationId: $prefix . '.delete',
                method: 'DELETE',
                path: $basePath . '/:id',
                controller: $controller,
                task: 'delete',
                title: 'Delete ' . $convention['resource'],
                description: 'Deletes an existing ' . $convention['resource'] . '.',
                inputSchema: $this->objectSchema(['id' => $idSchema], ['id']),
                outputSchema: null,
                pathParameters: ['id' => $this->parameter('id', $idSchema)],
                acl: ['component' => $component, 'action' => 'core.delete', 'resourceParameter' => 'id'],
                annotations: $this->annotations('DELETE'),
                exposeToMcp: $configuration->exposeToMcp,
                successStatus: 204,
                tags: [$tag],
            ),
        ];
    }

    /**
     * @return array{
     *     component: string,
     *     collection: string,
     *     resource: string,
     *     resourceClass: class-string,
     *     queryClass: class-string,
     *     basePath: string,
     *     controller: string,
     *     operationPrefix: string
     * }
     */
    private function deriveConvention(\ReflectionClass $controller, ResourceOperations $configuration): array
    {
        if (!preg_match(
            '/^Joomla\\\\Component\\\\([^\\\\]+)\\\\Api\\\\Controller$/',
            $controller->getNamespaceName(),
            $matches,
        )) {
            throw new \LogicException(
                \sprintf(
                    'The controller namespace %s does not follow the Joomla API convention.',
                    $controller->getNamespaceName(),
                ),
            );
        }

        $componentName  = $matches[1];
        $component      = strtolower($componentName);
        $controllerName = preg_replace('/Controller$/', '', $controller->getShortName());
        $collection     = strtolower($controllerName);
        $inflector      = InflectorFactory::create()->build();
        $resource       = $inflector->singularize($controllerName);
        $resourceClass  = $configuration->resourceClass
            ?? \sprintf('Joomla\\Component\\%s\\Api\\Definition\\Resource\\%s', $componentName, $resource);
        $queryClass = \sprintf('Joomla\\Component\\%s\\Api\\Definition\\ListQuery\\%s', $componentName, $controllerName);

        if (!class_exists($resourceClass)) {
            throw new \LogicException(
                \sprintf('The convention-derived resource class %s does not exist.', $resourceClass),
            );
        }

        return [
            'component'       => 'com_' . $component,
            'collection'      => $collection,
            'resource'        => strtolower($resource),
            'resourceClass'   => $resourceClass,
            'queryClass'      => $queryClass,
            'basePath'        => $configuration->basePath ?? \sprintf('v1/%s/%s', $component, $collection),
            'controller'      => $configuration->controller ?? $collection,
            'operationPrefix' => \sprintf('%s.%s', $component, $collection),
        ];
    }

    /**
     * Adds the framework-level pagination parameters that Joomla's API controller reads for every list endpoint, so a
     * resource's query DTO mirrors only its own filters and does not restate pagination itself.
     *
     * @param array<string, mixed> $querySchema
     *
     * @return array<string, mixed>
     */
    private function withPagination(array $querySchema): array
    {
        $querySchema['properties'] ??= [];

        $querySchema['properties']['limit'] = [
            'type'        => ['integer', 'null'],
            'default'     => null,
            'description' => 'The maximum number of items to return. Omitted, the component default applies.',
            'example'     => 50,
        ];

        $querySchema['properties']['offset'] = [
            'type'        => ['integer', 'null'],
            'default'     => null,
            'description' => 'The number of items to skip before the first returned one, for paging through the result set.',
            'example'     => 0,
        ];

        return $querySchema;
    }

    /**
     * Maps the transport-neutral query DTO to Joomla's established query-string convention.
     *
     * @param array<string, mixed> $querySchema
     *
     * @return array<string, array{argument: string, schema: array<string, mixed>}>
     */
    private function queryParameters(array $querySchema): array
    {
        $parameters = [];

        foreach ($querySchema['properties'] ?? [] as $name => $schema) {
            $parameters[$this->queryParameterName($name)] = $this->parameter($name, $schema);
        }

        return $parameters;
    }

    /**
     * Routes a query field to Joomla's established query-string group: ordering and direction to list[], offset and
     * limit to the JSON:API page[] group the API controller reads, and everything else to filter[].
     */
    private function queryParameterName(string $name): string
    {
        return match (true) {
            \in_array($name, ['ordering', 'direction'], true) => \sprintf('list[%s]', $name),
            \in_array($name, ['limit', 'offset'], true)       => \sprintf('page[%s]', $name),
            default                                           => \sprintf('filter[%s]', $name),
        };
    }

    /**
     * @param array<string, mixed> $schema
     *
     * @return array{argument: string, schema: array<string, mixed>}
     */
    private function parameter(string $argument, array $schema): array
    {
        return ['argument' => $argument, 'schema' => $schema];
    }

    /**
     * @return array<string, bool>
     */
    private function annotations(string $method): array
    {
        return [
            'readOnlyHint'    => \in_array($method, ['GET', 'HEAD', 'OPTIONS'], true),
            'destructiveHint' => $method === 'DELETE',
            'idempotentHint'  => \in_array($method, ['GET', 'HEAD', 'OPTIONS', 'PUT', 'DELETE'], true),
        ];
    }

    /**
     * @param array<string, array<string, mixed>> $properties
     * @param list<string> $required
     *
     * @return array<string, mixed>
     */
    private function objectSchema(array $properties, array $required = []): array
    {
        $schema = [
            'type'                 => 'object',
            'additionalProperties' => false,
            'properties'           => $properties,
        ];

        if ($required !== []) {
            $schema['required'] = $required;
        }

        return $schema;
    }

    /**
     * @param array<string, mixed> $idSchema
     * @param array<string, mixed> $bodySchema
     *
     * @return array<string, mixed>
     */
    private function mergeInputSchemas(array $idSchema, array $bodySchema): array
    {
        $properties = ['id' => $idSchema] + ($bodySchema['properties'] ?? []);

        return $this->objectSchema($properties, ['id']);
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyObjectSchema(): array
    {
        return $this->objectSchema([]);
    }
}
