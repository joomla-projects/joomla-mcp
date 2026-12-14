<?php

/**
 * @package     Joomla.Platform
 * @subpackage  WebService
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\CMS\WebService\Operation;

/**
 * Canonical transport-neutral definition of a web service operation: what one route of the API takes and returns.
 *
 * @since  __DEPLOY_VERSION__
 */
final readonly class OperationDefinition
{
    /**
     * @param array<string, mixed> $inputSchema
     * @param array<string, mixed>|null $outputSchema
     * @param array<string, mixed> $requestBodySchema
     * @param array<string, array{argument: string, schema: array<string, mixed>}> $queryParameters
     * @param array<string, array{argument: string, schema: array<string, mixed>, rule?: string}> $pathParameters
     * @param array<string, mixed> $acl
     * @param string $operationId The unique name of the operation.
     * @param string $name The name of the operation without its context. Routes that lead to the same task of a
     *        controller for different contexts share it.
     * @param array<string, string|int> $context The values the route sets for the context of the controller, such as
     *        the extension whose categories it serves.
     * @param array<string, ContextParameter> $contextParameters What the values of the context mean, by name.
     * @param list<string> $tags
     * @param class-string<\Joomla\CMS\WebService\Definition\Resource\ResourceInterface>|null $resourceClass The resource the
     *        operation returns, if it returns one.
     * @param OperationType|null $responseType The projection of the resource in the response: READ for a single
     *        resource, LIST for the rows of a list.
     *
     * @since  __DEPLOY_VERSION__
     */
    public function __construct(
        public string $operationId,
        public string $name,
        public string $method,
        public string $path,
        public string $controller,
        public string $task,
        public string $title,
        public string $description,
        public array $inputSchema,
        public ?array $outputSchema,
        public array $requestBodySchema = [],
        public array $queryParameters = [],
        public array $pathParameters = [],
        public array $acl = [],
        public array $context = [],
        public array $contextParameters = [],
        public bool $exposeToMcp = true,
        public bool $public = false,
        public int $successStatus = 200,
        public array $tags = [],
        public ?string $resourceClass = null,
        public ?OperationType $responseType = null,
    ) {
    }
}
