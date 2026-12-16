<?php

namespace Joomla\Tests\Unit\Component\MCP\Api\Tool;

use Joomla\CMS\User\User;
use Joomla\CMS\WebService\Operation\OperationCompiler;
use Joomla\CMS\WebService\Operation\OperationDefinition;
use Joomla\Component\Content\Api\Controller\ArticlesController;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Dispatcher\WebserviceDispatcher;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\OperationInput;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\OperationResult;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\WebserviceTool;
use Joomla\Tests\Unit\Libraries\Cms\WebService\Operation\ApiRoutes;
use PHPUnit\Framework\TestCase;

final class WebserviceToolTest extends TestCase
{
    private function dispatcherReturning(OperationResult $result): WebserviceDispatcher
    {
        return new class ($result) extends WebserviceDispatcher {
            public function __construct(private readonly OperationResult $result)
            {
            }

            public function dispatch(OperationDefinition $operation, OperationInput $input): OperationResult
            {
                return $this->result;
            }
        };
    }

    private function tool(int $operationIndex, OperationResult $result): WebserviceTool
    {
        $operation = (new OperationCompiler())->compile(ArticlesController::class, ApiRoutes::createCrudRoutes('v1/content/articles', 'articles', ['component' => 'com_content']))[$operationIndex];

        return new WebserviceTool($operation, $this->dispatcherReturning($result));
    }

    public function testACollectionReportsAnObjectOutputSchema(): void
    {
        // MCP requires an object at the top level of an output schema. A bare array makes a client reject the
        // whole tool list, not just this tool.
        $schema = $this->tool(0, new OperationResult(200, []))->getSchema()['outputSchema'];

        self::assertSame('object', $schema['type']);
        self::assertSame('array', $schema['properties']['items']['type']);
        self::assertSame(['items'], $schema['required']);
    }

    public function testASingleResourceReportsItsSchemaUnchanged(): void
    {
        $schema = $this->tool(1, new OperationResult(200, []))->getSchema()['outputSchema'];

        self::assertSame('object', $schema['type']);
        self::assertArrayNotHasKey('items', $schema['properties']);
    }

    public function testCollectionRowsAreReportedUnderTheSchemaKey(): void
    {
        $rows   = [['id' => 1], ['id' => 2]];
        $result = $this->tool(0, new OperationResult(200, $rows))->execute([]);

        self::assertFalse($result->isError());
        self::assertSame(['items' => $rows], $result->getStructuredContent());
    }

    public function testASingleResourceIsReportedAsIs(): void
    {
        $article = ['id' => 7, 'title' => 'Example'];
        $result  = $this->tool(1, new OperationResult(200, $article))->execute(['id' => 7]);

        self::assertSame($article, $result->getStructuredContent());
    }

    public function testAFailedCallReportsNoStructuredContent(): void
    {
        $result = $this->tool(0, new OperationResult(500, ['errors' => [['title' => 'Boom']]]))->execute([]);

        self::assertTrue($result->isError());
        self::assertNull($result->getStructuredContent());
    }

    public function testThePagingMetaOfAListIsReportedNextToItsItems(): void
    {
        $result = $this->tool(0, new OperationResult(200, [['id' => 1]], ['total-pages' => 6]))->execute([]);

        self::assertSame(['items' => [['id' => 1]], 'meta' => ['total-pages' => 6]], $result->getStructuredContent());
    }

    public function testACollectionSchemaDeclaresTheOptionalMeta(): void
    {
        $schema = $this->tool(0, new OperationResult(200, []))->getSchema()['outputSchema'];

        self::assertArrayHasKey('meta', $schema['properties']);
        self::assertSame(['items'], $schema['required']);
    }

    public function testEveryToolIsOfferedWhateverTheUserMayDo(): void
    {
        // A client reads the list once, and permissions on single records cannot be known here.
        $user = $this->createStub(User::class);
        $user->method('authorise')->willReturn(false);

        foreach ([0, 1, 2, 3, 4] as $index) {
            self::assertTrue($this->tool($index, new OperationResult(200, []))->isAuthorised($user));
        }
    }

    public function testPermissionsAreLeftToTheWebService(): void
    {
        // The tool asks for no permission itself: the dispatcher of the web service does, for every call.
        $operation  = (new OperationCompiler())->compile(ArticlesController::class, ApiRoutes::createCrudRoutes('v1/content/articles', 'articles', ['component' => 'com_content']))[0];
        $dispatcher = $this->createMock(WebserviceDispatcher::class);
        $dispatcher->expects(self::once())->method('dispatch')->willReturn(
            new OperationResult(403, ['errors' => [['status' => '403', 'title' => 'Forbidden', 'detail' => 'Not allowed']]]),
        );

        $result = (new WebserviceTool($operation, $dispatcher))->execute([]);

        self::assertTrue($result->isError());
        self::assertStringContainsString('Not allowed', $result->getContent()[0]->text);
    }
}
