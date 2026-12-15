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
use Joomla\CMS\WebService\Definition\Attribute\Property\CustomFields;
use Joomla\CMS\WebService\Definition\Resource\Schema\SchemaFactory;
use Joomla\CMS\WebService\Operation\Attribute\ResourceOperations;
use Joomla\Router\Route;

/**
 * Describes the operations of an attributed Joomla API controller from the routes that lead to it.
 *
 * The result is faithful to the API: one operation for each route, with the path and method of that route. What a
 * consumer makes of it, such as one tool for all contexts of a controller, is up to the consumer.
 *
 * @since  __DEPLOY_VERSION__
 */
final class OperationCompiler
{
    public function __construct(private readonly SchemaFactory $schemaFactory = new SchemaFactory())
    {
    }

    /**
     * Describes the operations the routes to a controller stand for, one for each route.
     *
     * @param class-string $controllerClass
     * @param Route[]      $routes          The API routes that lead to the controller. They decide which operations
     *                                      exist, with which method, path and path parameters, and whether they
     *                                      are public.
     *
     * @return list<OperationDefinition>
     *
     * @since  __DEPLOY_VERSION__
     */
    public function compile(string $controllerClass, array $routes): array
    {
        $reflection = new \ReflectionClass($controllerClass);
        $attributes = $reflection->getAttributes(ResourceOperations::class);

        // A controller no route leads to is not part of the API.
        if ($attributes === [] || $routes === []) {
            return [];
        }

        /** @var ResourceOperations $configuration */
        $configuration = $attributes[0]->newInstance();
        $convention    = $this->deriveConvention($reflection, $configuration, $routes);
        $operations    = [];

        foreach ($routes as $route) {
            // The first route names the controller. A route that leads elsewhere says nothing about it.
            if (
                ($route->getDefaults()['component'] ?? null) !== $convention['component']
                || explode('.', (string) $route->getController(), 2)[0] !== $convention['controller']
            ) {
                continue;
            }

            // Only the tasks of the API controller are known so far. A task of its own needs a description of its own.
            $task = ResourceTask::tryFrom(explode('.', (string) $route->getController(), 2)[1] ?? '');

            if ($task === null) {
                continue;
            }

            $context = $this->getRouteContext($route, $configuration->context);

            // A route that does not say which context it serves cannot reach the records of the controller.
            if ($context === null) {
                continue;
            }

            $operation = $this->createOperation($task, $route, $context, $convention, $configuration);

            $operations[$operation->operationId] ??= $operation;
        }

        return array_values($operations);
    }

    /**
     * Describes the operation a route to a task of the API controller stands for.
     *
     * @param array<string, string|int> $context     The values the route sets for the context of the controller
     * @param array<string, mixed>      $convention  See deriveConvention()
     *
     * @since  __DEPLOY_VERSION__
     */
    private function createOperation(
        ResourceTask $task,
        Route $route,
        array $context,
        array $convention,
        ResourceOperations $configuration,
    ): OperationDefinition {
        $resourceClass   = $convention['resourceClass'];
        $resource        = $convention['resource'];
        $collection      = $convention['collection'];
        $name            = $convention['operationPrefix'] . '.' . $task->getVerb();
        $pathParameters  = $this->getPathParameters($route, $resourceClass);
        $pathSchemas     = array_map(static fn (array $parameter) => $parameter['schema'], $pathParameters);
        $requestType     = $task->getRequestType();
        $responseType    = $task->getResponseType();
        $bodySchema      = $requestType === null ? [] : $this->schemaFactory->create($resourceClass, $requestType);
        $queryParameters = [];

        $acl = ['component' => $convention['component']];

        if ($task->getAclAction() !== null) {
            $acl['action'] = $task->getAclAction();

            // The permission can be granted for the single record the path names.
            if ($task !== ResourceTask::CREATE && \array_key_exists('id', $pathParameters)) {
                $acl['resourceParameter'] = 'id';
            }
        }

        $contextParameters = [];

        foreach ($configuration->context as $parameter) {
            $contextParameters[$parameter->name] = $parameter;

            if ($parameter->getComponents([$context[$parameter->name]]) !== []) {
                $acl['contextComponents'] = $parameter->getComponents([$context[$parameter->name]]);
            }
        }

        switch ($task) {
            case ResourceTask::LIST:
                $queryClass  = $convention['queryClass'];
                $querySchema = class_exists($queryClass)
                    ? $this->schemaFactory->create($queryClass)
                    : $this->emptyObjectSchema();

                // Pagination is a framework concern the API controller reads for every list endpoint, so it is added
                // here for every resource rather than declared on each query DTO.
                $querySchema     = $this->withPagination($querySchema);
                $queryParameters = $this->queryParameters($querySchema);
                $inputSchema     = $this->addPathParameters($pathSchemas, $querySchema);
                $outputSchema    = ['type' => 'array', 'items' => $this->schemaFactory->create($resourceClass, $responseType)];
                $title           = 'List ' . $collection;
                $description     = 'Returns a filtered list of ' . $collection . '.';
                break;

            case ResourceTask::READ:
                $title       = 'Get ' . $resource;
                $description = 'Returns one ' . $resource . ' by identifier.';
                break;

            case ResourceTask::CREATE:
                $title       = 'Create ' . $resource;
                $description = 'Creates a new ' . $resource . '.';
                break;

            case ResourceTask::UPDATE:
                $title       = 'Update ' . $resource;
                $description = 'Updates selected properties of an existing ' . $resource . '.';
                break;

            case ResourceTask::DELETE:
                $title       = 'Delete ' . $resource;
                $description = 'Deletes an existing ' . $resource . '.';
                break;
        }

        return new OperationDefinition(
            operationId: $this->createOperationId($name, $context),
            name: $name,
            method: $route->getMethods()[0] ?? 'GET',
            path: $route->getPattern(),
            controller: $convention['controller'],
            task: $task->value,
            title: $title,
            description: $description,
            inputSchema: $inputSchema ?? $this->addPathParameters($pathSchemas, $bodySchema),
            outputSchema: $outputSchema
                ?? ($responseType === null ? null : $this->schemaFactory->create($resourceClass, $responseType)),
            requestBodySchema: $bodySchema,
            queryParameters: $queryParameters,
            pathParameters: $pathParameters,
            acl: $acl,
            context: $context,
            contextParameters: $contextParameters,
            exposeToMcp: $configuration->exposeToMcp,
            public: (bool) ($route->getDefaults()['public'] ?? false),
            successStatus: $task->getSuccessStatus(),
            tags: [ucfirst($collection)],
            resourceClass: $responseType === null ? null : $resourceClass,
            responseType: $responseType,
            requestType: $requestType,
            readOnly: $task->isReadOnly(),
            destructive: $task->isDestructive(),
            idempotent: $task->isIdempotent(),
            requestBodyNames: $requestType === null ? [] : $this->getRequestBodyNames($resourceClass),
        );
    }

    /**
     * Finds the fields of a resource the web service accepts under another key than the resource names them.
     *
     * @param class-string $resourceClass
     *
     * @return array<string, string>
     *
     * @since  __DEPLOY_VERSION__
     */
    private function getRequestBodyNames(string $resourceClass): array
    {
        $names = [];

        foreach ((new \ReflectionClass($resourceClass))->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
            foreach ($property->getAttributes(CustomFields::class) as $attribute) {
                $names[$property->getName()] = $attribute->newInstance()->transportName;
            }
        }

        return $names;
    }

    /**
     * Names an operation uniquely. Routes that lead to the same task for different contexts share their name, so the
     * values of the context tell them apart.
     *
     * @param array<string, string|int> $context
     *
     * @since  __DEPLOY_VERSION__
     */
    private function createOperationId(string $name, array $context): string
    {
        foreach ($context as $value) {
            $name .= '.' . preg_replace('/[^A-Za-z0-9_]+/', '_', (string) $value);
        }

        return $name;
    }

    /**
     * Reads the values a route sets for the context of the controller.
     *
     * A route carries defaults next to the component it belongs to, such as the extension whose categories it
     * serves. Every web services plugin that mounts the controller contributes a route with a value of its own.
     *
     * @param list<ContextParameter> $parameters
     *
     * @return array<string, string|int>|null Null when the route lacks one of the values.
     *
     * @since  __DEPLOY_VERSION__
     */
    private function getRouteContext(Route $route, array $parameters): ?array
    {
        $defaults = $route->getDefaults();
        $context  = [];

        foreach ($parameters as $parameter) {
            if (!\array_key_exists($parameter->name, $defaults)) {
                return null;
            }

            $context[$parameter->name] = $defaults[$parameter->name];
        }

        return $context;
    }

    /**
     * Describes the variables of a route as parameters of the operation.
     *
     * The identifier is a number unless the resource declares it as text, as a language override does with its
     * constant.
     *
     * @param class-string $resourceClass
     *
     * @return array<string, array{argument: string, schema: array<string, mixed>, rule?: string}>
     *
     * @since  __DEPLOY_VERSION__
     */
    private function getPathParameters(Route $route, string $resourceClass): array
    {
        $parameters = [];
        $rules      = $route->getRules();
        $idType     = property_exists($resourceClass, 'id') ? (new \ReflectionProperty($resourceClass, 'id'))->getType() : null;
        $idIsText   = $idType instanceof \ReflectionNamedType && $idType->getName() === 'string';

        foreach ($route->getRouteVariables() as $name) {
            $schema = match (true) {
                $name === 'id' && !$idIsText => ['type' => 'integer', 'minimum' => 1, 'description' => 'The resource identifier.'],
                $name === 'id'               => ['type' => 'string', 'description' => 'The resource identifier.'],
                default                      => ['type' => 'string'],
            };

            $parameters[$name] = $this->parameter($name, $schema);

            if (isset($rules[$name])) {
                $parameters[$name]['rule'] = $rules[$name];
            }
        }

        return $parameters;
    }

    /**
     * @return array{
     *     component: string,
     *     collection: string,
     *     resource: string,
     *     resourceClass: class-string,
     *     queryClass: class-string,
     *     controller: string,
     *     operationPrefix: string
     * }
     */
    private function deriveConvention(
        \ReflectionClass $controller,
        ResourceOperations $configuration,
        array $routes,
    ): array {
        // The routes name the component and the controller, the way the API router hands them to the dispatcher.
        $component      = (string) ($routes[0]->getDefaults()['component'] ?? '');
        $routedName     = explode('.', (string) $routes[0]->getController(), 2)[0];

        $namespace = $controller->getNamespaceName();

        // The definitions live next to the controllers, whatever namespace the component uses.
        $apiNamespace = preg_replace('/\\\\Controller$/', '', $namespace, 1, $found);

        if ($found !== 1) {
            throw new \LogicException(\sprintf('The controller namespace %s does not end in Controller.', $namespace));
        }

        $component      = preg_replace('/^com_/', '', $component);

        if ($component === '' || $routedName === '') {
            throw new \LogicException('The routes to a controller have to name its component and the controller.');
        }

        $controllerName = preg_replace('/Controller$/', '', $controller->getShortName());
        $collection     = strtolower($routedName);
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
            'controller'      => $routedName,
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
     * Puts the parameters of the path in front of the fields of a query or body. The parameters are required.
     *
     * @param array<string, array<string, mixed>> $pathSchemas
     * @param array<string, mixed>                $schema       The schema of the query or body, if there is one.
     *
     * @return array<string, mixed>
     */
    private function addPathParameters(array $pathSchemas, array $schema = []): array
    {
        if ($schema === []) {
            return $this->objectSchema($pathSchemas, array_keys($pathSchemas));
        }

        if ($pathSchemas === []) {
            return $schema;
        }

        // A value in the path identifies the record, so the fields next to it are a partial change of it. The body
        // only requires what its definition asks for in this operation.
        $required = array_values(array_unique([...array_keys($pathSchemas), ...($schema['required'] ?? [])]));

        return $this->objectSchema($pathSchemas + ($schema['properties'] ?? []), $required);
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyObjectSchema(): array
    {
        return $this->objectSchema([]);
    }
}
