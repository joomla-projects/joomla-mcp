<?php

/**
 * @package         Joomla.MCP
 * @subpackage      com_mcp
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license         GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Joomla\Component\MCP\Api\Core;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\MCP\Prompt\PromptInterface;
use Joomla\CMS\MCP\Prompt\PromptResult;
use Joomla\CMS\MCP\Resource\ResourceInterface;
use Joomla\CMS\MCP\Resource\ResourceResult;
use Joomla\CMS\MCP\Resource\ResourceTemplateInterface;
use Joomla\CMS\MCP\Tool\ToolInterface;
use Joomla\CMS\MCP\Tool\ToolResult;
use Joomla\CMS\User\CurrentUserTrait;
use Joomla\CMS\User\User;
use Joomla\Component\MCP\Api\Auth\AuthServiceInterface;
use Joomla\Component\MCP\Api\Exception\AbilityNotFoundException;
use Joomla\Registry\Registry;
use Laminas\Diactoros\Response;
use Laminas\Diactoros\Response\JsonResponse;
use Laminas\Diactoros\Stream;
use Mcp\Server\HttpServerRunner;
use Mcp\Server\McpServerException;
use Mcp\Server\Server;
use Mcp\Server\Transport\Http\BufferedIo;
use Mcp\Server\Transport\Http\HttpMessage;
use Mcp\Types\CallToolResult;
use Mcp\Types\GetPromptResult;
use Mcp\Types\ListPromptsResult;
use Mcp\Types\ListResourcesResult;
use Mcp\Types\ListResourceTemplatesResult;
use Mcp\Types\ListToolsResult;
use Mcp\Types\Prompt;
use Mcp\Types\ReadResourceResult;
use Mcp\Types\Resource;
use Mcp\Types\ResourceTemplate;
use Mcp\Types\Tool;
use Psr\Http\Message\ResponseInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

/**
 * MCP HTTP Endpoint for remote access
 *
 * @since  __DEPLOY_VERSION__
 */
class McpEndpoint
{
    use CurrentUserTrait;

    /**
     * @since __DEPLOY_VERSION__
     */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param AbilityRegistry $abilityRegistry Ability registry
     * @param array           $config          Configuration. Possible keys:
     *                        - logger: Logger instance, defaults to NullLogger
     *                        - server_name: Server name, defaults to 'Joomla MCP Server'
     *
     * @since  __DEPLOY_VERSION__
     */
    public function __construct(
        private readonly AbilityRegistry $abilityRegistry,
        private readonly AuthServiceInterface $authService,
        private readonly array $config = []
    ) {
        $this->logger = $this->config['logger'] ?? new NullLogger();
    }

    /**
     * Invoke the endpoint
     *
     * @param HttpMessage $request
     * @return ResponseInterface
     * @since  __DEPLOY_VERSION__
     */
    public function handle(HttpMessage $request): ResponseInterface
    {
        try {
            $headers     = $request->getHeaders();
            $queryParams = $request->getQueryParams();

            $this->logger->debug("MCP: Request method: " . $request->getMethod());
            // Redact the Authorization header before logging.
            $loggableHeaders = $headers;

            foreach (array_keys($loggableHeaders) as $name) {
                if (strcasecmp((string) $name, 'Authorization') === 0) {
                    $loggableHeaders[$name] = '***';
                }
            }

            $this->logger->debug("MCP: Request headers: " . json_encode($loggableHeaders));
            $this->logger->debug("MCP: Query params: " . json_encode($queryParams));

            // Authenticate via the Authorization: Bearer header
            $token = $this->extractToken($request);

            if (!$token) {
                $this->logger->error("MCP: No token found in Authorization header");

                return $this->createUnauthorizedResponse('Missing authentication token');
            }

            $this->logger->debug("MCP: Token received");

            $clientConnection = $this->authService->validateToken($token);

            if ($clientConnection === null) {
                $this->logger->error("MCP: Token validation failed");

                return $this->createUnauthorizedResponse('Invalid or expired token');
            }

            $this->logger->info(\sprintf(
                'MCP: Authenticated as client %d (%s), acting as user %d',
                $clientConnection->id,
                $clientConnection->name,
                $clientConnection->userId,
            ));
            $user = new User($clientConnection->userId);

            // A token outlives changes to its user, so a deleted or blocked user must not get in with it.
            if (!$user->id || $user->block) {
                $this->logger->error('MCP: Token belongs to a missing or blocked user: ' . $clientConnection->userId);

                return $this->createUnauthorizedResponse('Invalid or expired token');
            }

            $this->setCurrentUser($user);
            Factory::getApplication()->loadIdentity($user);
            Factory::getSession()->set('user', $user);

            $server = new Server($this->config['server_name'] ?? 'Joomla MCP Server');

            // Register handlers
            $this->registerAbilities($server, $this->abilityRegistry->forUser($user), $clientConnection->params);

            /**
             * Clients of the handshake era send a session id, but nothing is kept between requests:
             * the store answers every id with an initialized session of the revision the request names.
             * Without the header the specification tells a server to assume 2025-03-26.
             */
            $sessionStore = new StatelessSessionStore($request->getHeader('MCP-Protocol-Version') ?? '2025-03-26');

            // The SDK would normally write status, headers and body directly to PHP's
            // output (header(), echo). BufferedIo captures the writes in memory so
            // we can return a proper response object to the controller instead.
            $io = new BufferedIo();

            $runner = new HttpServerRunner(
                $server,
                $server->createInitializationOptions(),
                ['enable_sse' => false],
                null,
                $sessionStore,
                $io
            );

            $runner->sendResponse($runner->handleRequest($request));

            // Forward the captured transport headers (Mcp-Session-Id, Content-Type, ...)
            $responseHeaders = [];

            foreach ($io->headers as [$name, $value]) {
                $responseHeaders[$name][] = $value;
            }

            // Pass the SDK output through byte-for-byte: a decode/re-encode round-trip
            // would turn empty JSON objects ({}) into empty arrays ([])
            $body = new Stream('php://temp', 'wb+');
            $body->write($io->buffer);
            $body->rewind();

            return new Response($body, $io->status ?? 200, $responseHeaders);
        } catch (\Throwable $e) {
            // Log the detail; return a generic message unless in debug mode.
            $this->logger->error('MCP: Unhandled exception: ' . $e->getMessage());

            $message = $this->isDebug()
                ? $e->getMessage()
                : 'An internal error occurred while handling the MCP request.';

            return new JsonResponse([
                'error'   => 'Internal Server Error',
                'message' => $message,
            ], 500);
        }
    }

    /**
     * Whether the application is running in debug mode
     *
     * @return  boolean
     *
     * @since   __DEPLOY_VERSION__
     */
    private function isDebug(): bool
    {
        try {
            return (bool) Factory::getApplication()->get('debug');
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Register MCP handlers
     *
     * @param Server          $server          Server instance
     * @param AbilityRegistry $abilityRegistry Ability registry
     * @param Registry        $clientParams    Client parameters
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    private function registerAbilities(Server $server, AbilityRegistry $abilityRegistry, Registry $clientParams = new Registry()): void
    {
        // Register tool/list handler
        $server->registerHandler('tools/list', function () use ($abilityRegistry, $clientParams) {
            return $this->toListToolsResult($abilityRegistry->getTools(), $clientParams);
        });

        // Register tool/call handler
        $server->registerHandler('tools/call', function ($params) use ($abilityRegistry, $clientParams) {
            $toolName  = $params->name;
            $arguments = $params->arguments;

            if (!$this->allows('tools', $toolName, $clientParams)) {
                throw McpServerException::unknownTool($toolName);
            }

            try {
                $tool = $abilityRegistry->getTool($toolName);
            } catch (AbilityNotFoundException) {
                throw McpServerException::unknownTool($toolName);
            }

            return $this->toCallToolResult($tool->execute($arguments));
        });

        // Register resources/list handler
        $server->registerHandler('resources/list', function () use ($abilityRegistry, $clientParams) {
            return $this->toListResourcesResult(array_filter(
                $abilityRegistry->getResources(),
                fn ($resource) => $this->allows('resources', $resource->getUri(), $clientParams),
            ));
        });

        // Register resources/read handler
        $server->registerHandler('resources/read', function ($params) use ($server, $abilityRegistry, $clientParams) {
            $unknown = static function () use ($server, $params): McpServerException {
                $modern = $server->getSession()?->clientSupportsFeature('resource_not_found_invalid_params') ?? false;

                return McpServerException::unknownResource($params->uri, $modern);
            };

            try {
                $resource = $abilityRegistry->getResource($params->uri);
            } catch (AbilityNotFoundException) {
                // Not a fixed resource; a template may cover the URI.
                $resource = null;
            }

            if ($resource !== null) {
                if (!$this->allows('resources', $resource->getUri(), $clientParams)) {
                    throw $unknown();
                }

                return $this->toReadResourceResult($resource->read());
            }

            try {
                [$template, $variables] = $abilityRegistry->matchResourceTemplate($params->uri);
            } catch (AbilityNotFoundException) {
                throw $unknown();
            }

            // A template is selected by its URI template, whatever URI it is read with.
            if (!$this->allows('resources', $template->getUriTemplate(), $clientParams)) {
                throw $unknown();
            }

            return $this->toReadResourceResult($template->read($params->uri, $variables));
        });

        // Register resources/templates/list handler
        $server->registerHandler('resources/templates/list', function () use ($abilityRegistry, $clientParams) {
            return $this->toListResourceTemplatesResult(array_filter(
                $abilityRegistry->getResourceTemplates(),
                fn ($template) => $this->allows('resources', $template->getUriTemplate(), $clientParams),
            ));
        });

        // Register prompts/list handler
        $server->registerHandler('prompts/list', function () use ($abilityRegistry, $clientParams) {
            return $this->toListPromptsResult(array_filter(
                $abilityRegistry->getPrompts(),
                fn ($prompt) => $this->allows('prompts', $prompt->getName(), $clientParams),
            ));
        });

        // Register prompts/get handler
        $server->registerHandler('prompts/get', function ($params) use ($abilityRegistry, $clientParams) {
            if (!$this->allows('prompts', $params->name, $clientParams)) {
                throw McpServerException::unknownPrompt($params->name);
            }

            try {
                $prompt = $abilityRegistry->getPrompt($params->name);
            } catch (AbilityNotFoundException) {
                throw McpServerException::unknownPrompt($params->name);
            }

            // The SDK hands the arguments over as an object with one property per argument.
            $arguments = json_decode(json_encode($params->arguments ?? []), true) ?: [];

            return $this->toGetPromptResult($prompt->get($arguments));
        });
    }

    /**
     * Convert a tool result to the SDK wire format
     *
     * @param ToolResult $result The tool result
     *
     * @return  CallToolResult
     *
     * @since   __DEPLOY_VERSION__
     */
    private function toCallToolResult(ToolResult $result): CallToolResult
    {
        $data = [
            'content' => array_map(static fn ($item) => $item->toArray(), $result->getContent()),
            'isError' => $result->isError(),
        ];

        // Omit the key entirely when unset: the SDK distinguishes absent from explicit null
        if ($result->getStructuredContent() !== null) {
            $data['structuredContent'] = $result->getStructuredContent();
        }

        return CallToolResult::fromResponseData($data);
    }

    /**
     * Convert a prompt result to the SDK wire format
     *
     * @param PromptResult $result The prompt result
     *
     * @return  GetPromptResult
     *
     * @since   __DEPLOY_VERSION__
     */
    private function toGetPromptResult(PromptResult $result): GetPromptResult
    {
        $data = ['messages' => array_map(static fn ($message) => $message->toArray(), $result->getMessages())];

        if ($result->getDescription() !== null) {
            $data['description'] = $result->getDescription();
        }

        return GetPromptResult::fromResponseData($data);
    }

    /**
     * Convert registered prompts to the SDK wire format
     *
     * @param PromptInterface[] $prompts The registered prompts
     *
     * @return  ListPromptsResult
     *
     * @since   __DEPLOY_VERSION__
     */
    private function toListPromptsResult(array $prompts): ListPromptsResult
    {
        $definitions = array_map(
            static fn ($prompt) => [
                'name'        => $prompt->getName(),
                'title'       => $prompt->getTitle(),
                'description' => $prompt->getDescription(),
                'arguments'   => $prompt->getArguments(),
            ],
            $prompts
        );

        return ListPromptsResult::fromResponseData(
            ['prompts' => $this->validDefinitions(Prompt::class, $definitions)]
        );
    }

    /**
     * Convert a resource result to the SDK wire format
     *
     * @param ResourceResult $result The resource result
     *
     * @return  ReadResourceResult
     *
     * @since   __DEPLOY_VERSION__
     */
    private function toReadResourceResult(ResourceResult $result): ReadResourceResult
    {
        return ReadResourceResult::fromResponseData(
            ['contents' => array_map(static fn ($item) => $item->toArray(), $result->getContents())]
        );
    }


    /**
     * Convert registered tools to the SDK wire format
     *
     * @param ToolInterface[] $tools        The registered tools
     * @param Registry        $clientParams Client parameters
     *
     * @return  ListToolsResult
     *
     * @since   __DEPLOY_VERSION__
     */
    private function toListToolsResult(array $tools, Registry $clientParams = new Registry()): ListToolsResult
    {
        $definitions = [];

        foreach ($tools as $tool) {
            if (!$this->allows('tools', $tool->getName(), $clientParams)) {
                continue;
            }

            $definition = [
                // Spread the entire schema (description, inputSchema, annotations)
                ...$tool->getSchema(),
                'name' => $tool->getName(),
            ];

            if ($clientParams->get('exclude_descriptions', false)) {
                unset($definition['description']);
            }

            $definitions[] = $definition;
        }

        return ListToolsResult::fromResponseData(['tools' => $this->validDefinitions(Tool::class, $definitions)]);
    }

    /**
     * Check whether a client may discover or use an ability.
     *
     * @param string   $kind         The kind of ability: tools, resources or prompts
     * @param string   $key          What the ability is selected by: the name of a tool or prompt, the URI of a
     *                               resource or the URI template of a resource template
     * @param Registry $clientParams Client parameters
     *
     * @return  boolean
     *
     * @since   __DEPLOY_VERSION__
     */
    private function allows(string $kind, string $key, Registry $clientParams): bool
    {
        // Clients without saved settings retain their existing access.
        $mode     = $clientParams->get($kind . '_mode', 'exclude');
        $selected = $clientParams->get($kind, []);

        if (!\in_array($mode, ['include', 'exclude'], true) || !\is_array($selected) || !array_is_list($selected)) {
            return false;
        }

        foreach ($selected as $entry) {
            if (!\is_string($entry) || $entry === '') {
                return false;
            }
        }

        $isSelected = \in_array($key, $selected, true);

        return $mode === 'include' ? $isSelected : !$isSelected;
    }

    /**
     * Convert registered resources to the SDK wire format
     *
     * @param ResourceInterface[] $resources The registered resources
     *
     * @return  ListResourcesResult
     *
     * @since   __DEPLOY_VERSION__
     */
    private function toListResourcesResult(array $resources): ListResourcesResult
    {
        $definitions = array_map(
            static fn ($resource) => [
                'uri'         => $resource->getUri(),
                'name'        => $resource->getName(),
                'title'       => $resource->getTitle(),
                'description' => $resource->getDescription(),
                'mimeType'    => $resource->getMimeType(),
            ],
            $resources
        );

        return ListResourcesResult::fromResponseData(['resources' => $this->validDefinitions(Resource::class, $definitions)]);
    }

    /**
     * Convert registered resource templates to the SDK wire format
     *
     * @param ResourceTemplateInterface[] $templates The registered resource templates
     *
     * @return  ListResourceTemplatesResult
     *
     * @since   __DEPLOY_VERSION__
     */
    private function toListResourceTemplatesResult(array $templates): ListResourceTemplatesResult
    {
        $definitions = array_map(
            static fn ($template) => [
                'name'        => $template->getName(),
                'uriTemplate' => $template->getUriTemplate(),
                'title'       => $template->getTitle(),
                'description' => $template->getDescription(),
                'mimeType'    => $template->getMimeType(),
            ],
            $templates
        );

        return ListResourceTemplatesResult::fromResponseData(
            ['resourceTemplates' => $this->validDefinitions(ResourceTemplate::class, $definitions)]
        );
    }

    /**
     * Drop the definitions the SDK rejects, so one invalid ability cannot fail the whole list
     *
     * @param class-string $type        The SDK type the definitions are validated as
     * @param array[]      $definitions The definitions in wire format
     *
     * @return  array[]  The valid definitions
     *
     * @since   __DEPLOY_VERSION__
     */
    private function validDefinitions(string $type, array $definitions): array
    {
        $valid = [];

        foreach ($definitions as $definition) {
            try {
                $type::fromArray($definition)->validate();
            } catch (\InvalidArgumentException $e) {
                $this->logger->warning(
                    \sprintf(
                        'MCP: Skipping invalid %s (%s): %s',
                        $type,
                        json_encode(array_intersect_key($definition, ['name' => 1, 'uri' => 1, 'uriTemplate' => 1])),
                        $e->getMessage()
                    )
                );

                continue;
            }

            $valid[] = $definition;
        }

        return $valid;
    }

    /**
     * Extract the bearer token from the request's Authorization header
     *
     * @param HttpMessage $request Request object
     *
     * @return  string|null  Token string or null if not found
     * @since   __DEPLOY_VERSION__
     */
    private function extractToken(HttpMessage $request): ?string
    {
        // Try Authorization header first (preferred method)
        $authHeader = $request->getHeader('Authorization') ?? '';

        // Try HTTP_AUTHORIZATION from the server environment
        if (empty($authHeader)) {
            $authHeader = $_SERVER['HTTP_AUTHORIZATION'] ?? '';
        }

        /**
         * Apache-specific fix: mod_php does not expose the Authorization header in the
         * environment, only via apache_request_headers().
         * See https://github.com/symfony/symfony/issues/19693 and the same handling in
         * plg_api-authentication_token.
         */
        if (
            empty($authHeader) && \PHP_SAPI === 'apache2handler'
            && \function_exists('apache_request_headers') && apache_request_headers() !== false
        ) {
            $apacheHeaders = array_change_key_case(apache_request_headers());

            if (\array_key_exists('authorization', $apacheHeaders)) {
                $authHeader = $apacheHeaders['authorization'];
            }
        }

        // Another Apache-specific fix (mod_rewrite/CGI setups pass the header only as
        // REDIRECT_HTTP_AUTHORIZATION). See https://github.com/symfony/symfony/issues/1813
        if (empty($authHeader)) {
            $authHeader = $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
        }

        if (preg_match('/Bearer\s+(\S+)/', $authHeader, $matches)) {
            return $matches[1];
        }

        return null;
    }

    /**
     * Create an unauthorized response
     *
     * @param string $message Error message
     *
     * @return  ResponseInterface  Response object
     * @since   __DEPLOY_VERSION__
     */
    private function createUnauthorizedResponse(string $message): ResponseInterface
    {
        return new JsonResponse([
            'error'   => 'Unauthorized',
            'message' => $message,
        ], 401);
    }
}
