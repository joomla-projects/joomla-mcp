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
use Joomla\Router\Route;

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
     * @param string       $component       The component the controller belongs to, such as com_content.
     * @param Route[]      $routes          The registered API routes; they decide which operations exist and supply the
     *                                      values of a declared context.
     *
     * @return list<OperationDefinition>
     *
     * @since  __DEPLOY_VERSION__
     */
    public function compile(string $controllerClass, string $component, array $routes = []): array
    {
        $reflection = new \ReflectionClass($controllerClass);
        $attributes = $reflection->getAttributes(ResourceOperations::class);

        if ($attributes === []) {
            return [];
        }

        /** @var ResourceOperations $configuration */
        $configuration = $attributes[0]->newInstance();
        $convention    = $this->deriveConvention($reflection, $configuration, $component);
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

        $operations = [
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

        $operations = $this->routedOperations($operations, $routes, $component, $controller);

        $context = [];

        foreach ($configuration->context as $parameter) {
            $values = $this->routeDefaults($routes, $component, $controller, $parameter->name);

            // No route leads to the controller with this context, so its operations cannot be reached.
            if ($values === []) {
                return [];
            }

            $context[] = [$parameter, $values];
        }

        return array_map(
            fn (OperationDefinition $operation) => $this->withContext($operation, $context),
            $operations,
        );
    }

    /**
     * Keeps the operations a route leads to. A controller inherits every task of the API controller, but only the
     * routed ones are part of the API: plugins, for one, can be listed, read and changed, not created or deleted.
     * Without any route to the controller there is nothing to compare with, and all operations are kept.
     *
     * @param OperationDefinition[] $operations
     * @param Route[]               $routes
     *
     * @return OperationDefinition[]
     *
     * @since  __DEPLOY_VERSION__
     */
    private function routedOperations(array $operations, array $routes, string $component, string $controller): array
    {
        $tasks = [];

        foreach ($routes as $route) {
            $target = explode('.', (string) $route->getController(), 2);

            if (($route->getDefaults()['component'] ?? null) === $component && $target[0] === $controller) {
                $tasks[] = $target[1] ?? '';
            }
        }

        if ($tasks === []) {
            return $operations;
        }

        return array_values(array_filter(
            $operations,
            static fn (OperationDefinition $operation) => \in_array($operation->task, $tasks, true),
        ));
    }

    /**
     * Collects the values the routes to a controller set for one of their defaults.
     *
     * A route carries defaults next to the component it belongs to, such as the extension whose categories it
     * serves. Every web services plugin that mounts the controller contributes a value.
     *
     * @param Route[] $routes
     *
     * @return list<string|int>
     */
    private function routeDefaults(array $routes, string $component, string $controller, string $name): array
    {
        $values = [];

        foreach ($routes as $route) {
            $defaults = $route->getDefaults();

            if (
                ($defaults['component'] ?? null) !== $component
                || explode('.', (string) $route->getController(), 2)[0] !== $controller
                || !\array_key_exists($name, $defaults)
                || \in_array($defaults[$name], $values, true)
            ) {
                continue;
            }

            $values[] = $defaults[$name];
        }

        return $values;
    }

    /**
     * Makes the context of a controller a required parameter of an operation.
     *
     * The value travels like a path parameter: the dispatcher puts it into the request where the route default
     * would have been.
     *
     * @param list<array{0: ContextParameter, 1: list<string|int>}> $context The parameters and their route values
     */
    private function withContext(OperationDefinition $operation, array $context): OperationDefinition
    {
        if ($context === []) {
            return $operation;
        }

        $inputSchema    = $operation->inputSchema;
        $pathParameters = $operation->pathParameters;
        $acl            = $operation->acl;
        $properties     = [];

        foreach ($context as [$parameter, $values]) {
            $schema                           = $parameter->getSchema($values);
            $properties[$parameter->name]     = $schema;
            $pathParameters[$parameter->name] = $this->parameter($parameter->name, $schema);

            if ($parameter->getComponents($values) !== []) {
                $acl['contextComponents'] = $parameter->getComponents($values);
            }
        }

        $inputSchema['properties'] = $properties + ($inputSchema['properties'] ?? []);
        $inputSchema['required']   = array_values(array_unique(
            [...array_keys($properties), ...($inputSchema['required'] ?? [])],
        ));

        return new OperationDefinition(...array_merge(get_object_vars($operation), [
            'inputSchema'    => $inputSchema,
            'pathParameters' => $pathParameters,
            'acl'            => $acl,
        ]));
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
    private function deriveConvention(
        \ReflectionClass $controller,
        ResourceOperations $configuration,
        string $component,
    ): array {
        $namespace = $controller->getNamespaceName();

        // The definitions live next to the controllers, whatever namespace the component uses.
        $apiNamespace = preg_replace('/\\\\Controller$/', '', $namespace, 1, $found);

        if ($found !== 1) {
            throw new \LogicException(\sprintf('The controller namespace %s does not end in Controller.', $namespace));
        }

        $component      = preg_replace('/^com_/', '', $component);
        $controllerName = preg_replace('/Controller$/', '', $controller->getShortName());
        $collection     = strtolower($controllerName);
        $inflector      = InflectorFactory::create()->build();
        $resource       = $inflector->singularize($controllerName);
        $resourceClass  = $configuration->resourceClass
            ?? \sprintf('%s\\Definition\\Resource\\%s', $apiNamespace, $resource);
        $queryClass = \sprintf('%s\\Definition\\ListQuery\\%s', $apiNamespace, $controllerName);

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
