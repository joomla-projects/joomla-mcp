<?php

/**
 * @package     Joomla.UnitTest
 * @subpackage  MCP
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Tests\Unit\Component\MCP\Api\Core;

use Joomla\CMS\MCP\Prompt\PromptInterface;
use Joomla\CMS\MCP\Prompt\PromptResult;
use Joomla\CMS\MCP\Resource\ResourceInterface;
use Joomla\CMS\MCP\Resource\ResourceResult;
use Joomla\CMS\MCP\Resource\ResourceTemplateInterface;
use Joomla\CMS\MCP\Tool\ToolInterface;
use Joomla\CMS\MCP\Tool\ToolResult;
use Joomla\Component\MCP\Api\Auth\AuthServiceInterface;
use Joomla\Component\MCP\Api\Core\AbilityRegistry;
use Joomla\Component\MCP\Api\Core\McpEndpoint;
use Joomla\Registry\Registry;
use Joomla\Tests\Unit\UnitTestCase;
use Mcp\Server\Server;
use Mcp\Server\ServerSession;
use Mcp\Shared\ErrorData;
use Mcp\Types\CallToolRequestParams;
use Mcp\Types\GetPromptRequestParams;
use Mcp\Types\JsonRpcMessage;
use Mcp\Types\JSONRPCRequest;
use Mcp\Types\ReadResourceRequestParams;
use Mcp\Types\RequestId;
use Mcp\Types\RequestParams;
use Mcp\Types\Result;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Tests client filtering through the registered MCP SDK handlers.
 *
 * @since  __DEPLOY_VERSION__
 */
class McpEndpointClientSelectionTest extends UnitTestCase
{
    /**
     * Listing and direct calls enforce the same include/exclude selection.
     *
     * @param   array  $params   Client parameters
     * @param   array  $allowed  Expected available tool names
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[DataProvider('clientSelections')]
    public function testListingAndCallingApplyTheSameSelection(array $params, array $allowed): void
    {
        $registry = new AbilityRegistry();
        $names    = ['content.articles.get', 'content.articles.delete', 'thirdparty.new'];

        foreach ($names as $name) {
            $tool = $this->createMock(ToolInterface::class);
            $tool->method('getName')->willReturn($name);
            $tool->method('getSchema')->willReturn(['inputSchema' => ['type' => 'object']]);
            $tool->expects($this->exactly(\in_array($name, $allowed, true) ? 1 : 0))->method('execute')
                ->with(['id' => 7])->willReturn(ToolResult::text($name));
            $registry->addAbility($tool);
        }

        $server = $this->createServer($registry, $params);
        $list   = $this->wire($this->dispatch($server, 'tools/list'));
        $this->assertSame($allowed, array_column($list['tools'], 'name'));

        foreach ($names as $name) {
            $result = $this->dispatch($server, 'tools/call', new CallToolRequestParams($name, ['id' => 7]));

            if (\in_array($name, $allowed, true)) {
                $this->assertInstanceOf(Result::class, $result);
                $this->assertSame($name, $this->wire($result)['content'][0]['text']);
            } else {
                $this->assertInstanceOf(ErrorData::class, $result);
                $this->assertSame(-32602, $result->code);
            }
        }

        $this->assertInstanceOf(ErrorData::class, $this->dispatch($server, 'tools/call', new CallToolRequestParams('unknown', [])));
    }

    /**
     * Includes defaults, new plugin tools, exact matching and invalid settings.
     *
     * @return  array
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function clientSelections(): array
    {
        $all = ['content.articles.get', 'content.articles.delete', 'thirdparty.new'];

        return [
            'legacy'            => [[], $all],
            'include selected'  => [['tools_mode' => 'include', 'tools' => ['content.articles.get', 'unavailable']], ['content.articles.get']],
            'exclude selected'  => [['tools_mode' => 'exclude', 'tools' => ['content.articles.delete', 'unavailable']], ['content.articles.get', 'thirdparty.new']],
            'include empty'     => [['tools_mode' => 'include', 'tools' => []], []],
            'exclude empty'     => [['tools_mode' => 'exclude', 'tools' => []], $all],
            'include missing'   => [['tools_mode' => 'include'], []],
            'include case'      => [['tools_mode' => 'include', 'tools' => ['Content.Articles.Get']], []],
            'exclude case'      => [['tools_mode' => 'exclude', 'tools' => ['Content.Articles.Get']], $all],
            'include cleared'   => [['tools_mode' => 'include', 'tools' => ''], []],
            'exclude cleared'   => [['tools_mode' => 'exclude', 'tools' => ''], $all],
            'null mode'         => [['tools_mode' => null, 'tools' => []], $all],
            'empty mode'        => [['tools_mode' => '', 'tools' => []], $all],
            'null selection'    => [['tools_mode' => 'exclude', 'tools' => null], $all],
            'invalid mode'      => [['tools_mode' => 'other', 'tools' => []], []],
            'invalid selection' => [['tools_mode' => 'exclude', 'tools' => 'content.articles.get'], []],
            'invalid member'    => [['tools_mode' => 'exclude', 'tools' => [null]], []],
        ];
    }

    /**
     * Only the advertised tool's top-level description is omitted.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function testDescriptionPreferencePreservesSchemaAndResults(): void
    {
        $schema = [
            'description' => 'Read the article.',
            'inputSchema' => [
                'type'        => 'object',
                'description' => 'Article filters.',
                'properties'  => ['description' => ['type' => 'string', 'description' => 'Filter description.']],
                'default'     => ['description' => 'Literal default.'],
                'required'    => ['description'],
            ],
        ];
        $tool = $this->createMock(ToolInterface::class);
        $tool->method('getName')->willReturn('content.articles.get');
        $tool->method('getSchema')->willReturn($schema);
        $tool->expects($this->once())->method('execute')->with([])
            ->willReturn(ToolResult::structured(['description' => 'Article content.']));
        $registry = new AbilityRegistry();
        $registry->addAbility($tool);
        $reduced = $this->createServer($registry, ['exclude_descriptions' => 1]);
        $full    = $this->createServer($registry);

        $reducedDefinition = $this->wire($this->dispatch($reduced, 'tools/list'))['tools'][0];
        $fullDefinition    = $this->wire($this->dispatch($full, 'tools/list'))['tools'][0];
        $this->assertArrayNotHasKey('description', $reducedDefinition);
        $this->assertEquals($schema['inputSchema'], $reducedDefinition['inputSchema']);
        $this->assertSame('Read the article.', $fullDefinition['description']);
        $this->assertSame($schema, $tool->getSchema());

        $result = $this->wire($this->dispatch($reduced, 'tools/call', new CallToolRequestParams('content.articles.get', [])));
        $this->assertSame(['description' => 'Article content.'], $result['structuredContent']);
    }

    /**
     * A plugin's schema cannot advertise a name outside the saved selection.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function testAdvertisedNameMatchesTheRegisteredTool(): void
    {
        $tool = $this->createStub(ToolInterface::class);
        $tool->method('getName')->willReturn('thirdparty.actual');
        $tool->method('getSchema')->willReturn(['name' => 'thirdparty.alias', 'inputSchema' => ['type' => 'object']]);
        $registry = new AbilityRegistry();
        $registry->addAbility($tool);
        $server = $this->createServer($registry, ['tools_mode' => 'include', 'tools' => ['thirdparty.actual']]);

        $this->assertSame(['thirdparty.actual'], array_column($this->wire($this->dispatch($server, 'tools/list'))['tools'], 'name'));
    }

    /**
     * A client's resource selection covers listing and reading, for fixed resources and templates alike.
     *
     * @param   array  $params   Client parameters
     * @param   array  $allowed  The URIs and URI templates the client may use
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[DataProvider('resourceSelections')]
    public function testResourcesAndTemplatesFollowTheSelection(array $params, array $allowed): void
    {
        $registry = new AbilityRegistry();

        foreach (['joomla://config', 'joomla://sysinfo'] as $uri) {
            $resource = $this->createMock(ResourceInterface::class);
            $resource->method('getUri')->willReturn($uri);
            $resource->method('getName')->willReturn(basename($uri));
            $resource->method('getMimeType')->willReturn('text/plain');
            $resource->expects($this->exactly(\in_array($uri, $allowed, true) ? 1 : 0))->method('read')
                ->willReturn(ResourceResult::text($uri, 'content'));
            $registry->addAbility($resource);
        }

        $template = $this->createMock(ResourceTemplateInterface::class);
        $template->method('getUriTemplate')->willReturn('joomla://articles/{id}');
        $template->method('getName')->willReturn('article');
        $template->method('getMimeType')->willReturn('text/plain');
        $template->expects($this->exactly(\in_array('joomla://articles/{id}', $allowed, true) ? 1 : 0))->method('read')
            ->willReturn(ResourceResult::text('joomla://articles/7', 'content'));
        $registry->addAbility($template);

        $server    = $this->createServer($registry, $params);
        $resources = array_column($this->wire($this->dispatch($server, 'resources/list'))['resources'], 'uri');
        $templates = array_column(
            $this->wire($this->dispatch($server, 'resources/templates/list'))['resourceTemplates'],
            'uriTemplate',
        );
        $this->assertSame($allowed, [...$resources, ...$templates]);

        // A template is read with a concrete URI and selected by its URI template.
        $reads = [
            'joomla://config'     => 'joomla://config',
            'joomla://sysinfo'    => 'joomla://sysinfo',
            'joomla://articles/7' => 'joomla://articles/{id}',
        ];

        foreach ($reads as $uri => $key) {
            $result = $this->dispatch($server, 'resources/read', new ReadResourceRequestParams($uri));

            $this->assertInstanceOf(\in_array($key, $allowed, true) ? Result::class : ErrorData::class, $result, $uri);
        }
    }

    /**
     * Cover clients without settings, both modes and a selected template.
     *
     * @return  array
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function resourceSelections(): array
    {
        $all = ['joomla://config', 'joomla://sysinfo', 'joomla://articles/{id}'];

        return [
            'legacy'           => [[], $all],
            'tools only saved' => [['tools_mode' => 'include', 'tools' => []], $all],
            'include resource' => [['resources_mode' => 'include', 'resources' => ['joomla://sysinfo']], ['joomla://sysinfo']],
            'include template' => [['resources_mode' => 'include', 'resources' => ['joomla://articles/{id}']], ['joomla://articles/{id}']],
            'include empty'    => [['resources_mode' => 'include', 'resources' => []], []],
            'exclude resource' => [['resources_mode' => 'exclude', 'resources' => ['joomla://config']], ['joomla://sysinfo', 'joomla://articles/{id}']],
            'exclude template' => [['resources_mode' => 'exclude', 'resources' => ['joomla://articles/{id}']], ['joomla://config', 'joomla://sysinfo']],
            'concrete uri'     => [['resources_mode' => 'include', 'resources' => ['joomla://articles/7']], []],
            'invalid mode'     => [['resources_mode' => 'other', 'resources' => []], []],
        ];
    }

    /**
     * A client's prompt selection covers listing and getting.
     *
     * @param   array  $params   Client parameters
     * @param   array  $allowed  The prompts the client may use
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[DataProvider('promptSelections')]
    public function testPromptsFollowTheSelection(array $params, array $allowed): void
    {
        $registry = new AbilityRegistry();
        $names    = ['summarise', 'translate'];

        foreach ($names as $name) {
            $prompt = $this->createMock(PromptInterface::class);
            $prompt->method('getName')->willReturn($name);
            $prompt->expects($this->exactly(\in_array($name, $allowed, true) ? 1 : 0))->method('get')
                ->willReturn(PromptResult::text($name));
            $registry->addAbility($prompt);
        }

        $server = $this->createServer($registry, $params);
        $this->assertSame($allowed, array_column($this->wire($this->dispatch($server, 'prompts/list'))['prompts'], 'name'));

        foreach ($names as $name) {
            $result = $this->dispatch($server, 'prompts/get', new GetPromptRequestParams($name));

            $this->assertInstanceOf(\in_array($name, $allowed, true) ? Result::class : ErrorData::class, $result, $name);
        }
    }

    /**
     * Cover clients without settings and both modes.
     *
     * @return  array
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function promptSelections(): array
    {
        return [
            'legacy'           => [[], ['summarise', 'translate']],
            'tools only saved' => [['tools_mode' => 'include', 'tools' => []], ['summarise', 'translate']],
            'include selected' => [['prompts_mode' => 'include', 'prompts' => ['translate']], ['translate']],
            'include empty'    => [['prompts_mode' => 'include', 'prompts' => []], []],
            'exclude selected' => [['prompts_mode' => 'exclude', 'prompts' => ['translate']], ['summarise']],
            'invalid mode'     => [['prompts_mode' => 'other', 'prompts' => []], []],
        ];
    }

    /**
     * Register the endpoint's handlers on an SDK server.
     *
     * @param   AbilityRegistry  $registry  Registered abilities
     * @param   array            $params    Client parameters
     *
     * @return  Server
     *
     * @since   __DEPLOY_VERSION__
     */
    private function createServer(AbilityRegistry $registry, array $params = []): Server
    {
        $endpoint = new McpEndpoint($registry, $this->createStub(AuthServiceInterface::class));
        $server   = new Server('Tool filter tests');
        (new \ReflectionMethod(McpEndpoint::class, 'registerAbilities'))->invoke($endpoint, $server, $registry, new Registry($params));

        return $server;
    }

    /**
     * Dispatch a protocol request and capture the response sent to the SDK session.
     *
     * @param   Server              $server  Registered server
     * @param   string              $method  Protocol method
     * @param   RequestParams|null  $params  Protocol parameters
     *
     * @return  Result|ErrorData
     *
     * @since   __DEPLOY_VERSION__
     */
    private function dispatch(Server $server, string $method, ?RequestParams $params = null): Result|ErrorData
    {
        $response = null;
        $session  = $this->createMock(ServerSession::class);
        $session->expects($this->once())->method('sendResponse')
            ->willReturnCallback(static function (RequestId $id, Result|ErrorData $result) use (&$response): void {
                $response = $result;
            });
        $server->setSession($session);
        $server->handleMessage(new JsonRpcMessage(new JSONRPCRequest('2.0', new RequestId(1), $params, $method)));
        $this->assertNotNull($response);

        return $response;
    }

    /**
     * Serialize SDK results as the MCP transport does.
     *
     * @param   Result|ErrorData  $result  Dispatched result
     *
     * @return  array
     *
     * @since   __DEPLOY_VERSION__
     */
    private function wire(Result|ErrorData $result): array
    {
        return json_decode(json_encode($result, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
    }
}
