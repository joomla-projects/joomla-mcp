<?php

namespace Joomla\Tests\Unit\Component\MCP\Api\Tool;

use Joomla\CMS\User\User;
use Joomla\CMS\WebService\Operation\OperationCompiler;
use Joomla\CMS\WebService\Operation\OperationDefinition;
use Joomla\Component\Categories\Api\Controller\CategoriesController;
use Joomla\Component\Content\Api\Controller\ArticlesController;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Dispatcher\WebserviceDispatcher;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\OperationInput;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\OperationResult;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\WebserviceTool;
use Joomla\Router\Route;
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
        $operation = (new OperationCompiler())->compile(ArticlesController::class, 'com_content')[$operationIndex];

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

    /**
     * @param list<string> $granted    Actions the user holds on com_content.
     * @param list<int>    $categories Categories the user may create in.
     */
    private function user(array $granted, array $categories = []): User
    {
        $user = $this->createMock(User::class);
        $user->method('authorise')->willReturnCallback(
            static fn (string $action, ?string $asset = null): bool => $asset === 'com_content' && \in_array($action, $granted, true),
        );
        $user->method('getAuthorisedCategories')->willReturn($categories);

        return $user;
    }

    private function toolFor(string $operationId): WebserviceTool
    {
        foreach ((new OperationCompiler())->compile(ArticlesController::class, 'com_content') as $operation) {
            if ($operation->operationId === $operationId) {
                return new WebserviceTool($operation, $this->dispatcherReturning(new OperationResult(200, [])));
            }
        }

        self::fail('Unknown operation ' . $operationId);
    }

    public function testEveryToolNeedsAccessToTheComponent(): void
    {
        $user = $this->user(['core.create', 'core.edit', 'core.delete']);

        foreach (['list', 'get', 'create', 'update', 'delete'] as $operation) {
            self::assertFalse($this->toolFor('content.articles.' . $operation)->isAuthorised($user), $operation);
        }
    }

    public function testReadingNeedsNoFurtherAction(): void
    {
        self::assertTrue($this->toolFor('content.articles.list')->isAuthorised($this->user(['core.manage'])));
        self::assertTrue($this->toolFor('content.articles.get')->isAuthorised($this->user(['core.manage'])));
    }

    public function testDeletingNeedsTheDeleteAction(): void
    {
        self::assertFalse($this->toolFor('content.articles.delete')->isAuthorised($this->user(['core.manage'])));
        self::assertTrue(
            $this->toolFor('content.articles.delete')->isAuthorised($this->user(['core.manage', 'core.delete'])),
        );
    }

    public function testCreatingIsAllowedThroughASingleCategory(): void
    {
        $tool = $this->toolFor('content.articles.create');

        self::assertFalse($tool->isAuthorised($this->user(['core.manage'])));
        self::assertTrue($tool->isAuthorised($this->user(['core.manage', 'core.create'])));
        self::assertTrue($tool->isAuthorised($this->user(['core.manage'], [13])));
    }

    public function testEditingNeedsTheEditActionOrEditOwn(): void
    {
        $tool = $this->toolFor('content.articles.update');

        self::assertFalse($tool->isAuthorised($this->user(['core.manage'])));
        self::assertTrue($tool->isAuthorised($this->user(['core.manage', 'core.edit'])));
        self::assertTrue($tool->isAuthorised($this->user(['core.manage', 'core.edit.own'])));
    }

    public function testAToolOfASharedControllerIsOfferedWhenOneOfItsComponentsIsAllowed(): void
    {
        $routes    = [
            new Route(['GET'], 'v1/content/categories', 'categories.displayList', [], ['component' => 'com_categories', 'extension' => 'com_content']),
            new Route(['GET'], 'v1/contacts/categories', 'categories.displayList', [], ['component' => 'com_categories', 'extension' => 'com_contact']),
        ];
        $operation = (new OperationCompiler())->compile(CategoriesController::class, 'com_categories', $routes)[0];
        $tool      = new WebserviceTool($operation, $this->dispatcherReturning(new OperationResult(200, [])));

        // The helper grants actions on com_content only; the routes also mount the controller for com_contact.
        self::assertTrue($tool->isAuthorised($this->user(['core.manage'])));
        self::assertFalse($tool->isAuthorised($this->user([])));
    }
}
