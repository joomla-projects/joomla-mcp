<?php

namespace Joomla\Tests\Unit\Component\MCP\Api\Tool;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\User\User;
use Joomla\CMS\WebService\Operation\OperationCompiler;
use Joomla\CMS\WebService\Operation\OperationDefinition;
use Joomla\Component\Categories\Api\Controller\CategoriesController;
use Joomla\Component\Content\Api\Controller\ArticlesController;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Dispatcher\WebserviceDispatcher;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\ContextMerger;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\OperationInput;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\OperationResult;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\WebserviceTool;
use Joomla\Router\Route;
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

        return new WebserviceTool($operation, $this->dispatcherReturning($result), application: $this->applicationOf($this->user(['core.manage'])));
    }

    private function applicationOf(?User $user): CMSApplicationInterface
    {
        $application = $this->createStub(CMSApplicationInterface::class);
        $application->method('getIdentity')->willReturn($user);

        return $application;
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
     * @param list<string> $granted Actions the user holds on com_content.
     */
    private function user(array $granted): User
    {
        $user = $this->createStub(User::class);
        $user->method('authorise')->willReturnCallback(
            static fn (string $action, ?string $asset = null): bool => $asset === 'com_content' && \in_array($action, $granted, true),
        );

        return $user;
    }

    /**
     * A tool whose dispatcher fails the test when it is reached.
     */
    private function toolFor(OperationDefinition $operation, ?User $user, bool $reached): WebserviceTool
    {
        $dispatcher = $this->createMock(WebserviceDispatcher::class);
        $dispatcher->expects($reached ? self::once() : self::never())->method('dispatch')->willReturn(new OperationResult(200, []));

        return new WebserviceTool($operation, $dispatcher, application: $this->applicationOf($user));
    }

    /**
     * @return array<string, OperationDefinition> The operations of the articles, by the last part of their name.
     */
    private function articleOperations(): array
    {
        $operations = [];

        foreach ((new OperationCompiler())->compile(ArticlesController::class, ApiRoutes::createCrudRoutes('v1/content/articles', 'articles', ['component' => 'com_content'])) as $operation) {
            $operations[substr(strrchr($operation->operationId, '.'), 1)] = $operation;
        }

        return $operations;
    }

    /**
     * @return list<OperationDefinition> The list of categories for com_content and com_contact, merged and unmerged.
     */
    private function categoryLists(): array
    {
        $operations = (new OperationCompiler())->compile(CategoriesController::class, [
            new Route(['GET'], 'v1/content/categories', 'categories.displayList', [], ['component' => 'com_categories', 'extension' => 'com_content']),
            new Route(['GET'], 'v1/contacts/categories', 'categories.displayList', [], ['component' => 'com_categories', 'extension' => 'com_contact']),
        ]);

        return [(new ContextMerger())->merge($operations)[0], ...$operations];
    }

    public function testEveryToolIsOfferedWhateverTheUserMayDo(): void
    {
        // A client reads the list once, and permissions on single records cannot be known here.
        foreach ($this->articleOperations() as $verb => $operation) {
            self::assertTrue($this->toolFor($operation, null, false)->isAuthorised($this->user([])), $verb);
        }
    }

    public function testACallNeedsAccessToTheComponent(): void
    {
        $arguments = ['list' => [], 'get' => ['id' => 7], 'create' => ['title' => 'New'], 'update' => ['id' => 7], 'delete' => ['id' => 7]];
        $user      = $this->user(['core.create', 'core.edit', 'core.delete']);

        foreach ($this->articleOperations() as $verb => $operation) {
            $result = $this->toolFor($operation, $user, false)->execute($arguments[$verb]);

            self::assertTrue($result->isError(), $verb);
            self::assertStringContainsString('you may not manage com_content', $result->getContent()[0]->text, $verb);
        }
    }

    public function testACallWithoutAUserIsRefused(): void
    {
        self::assertTrue($this->toolFor($this->articleOperations()['list'], null, false)->execute([])->isError());
    }

    public function testFurtherPermissionsAreLeftToTheWebService(): void
    {
        // The web service knows the record and what the user may do with it; the tool only asks for the component.
        $user = $this->user(['core.manage']);

        self::assertFalse($this->toolFor($this->articleOperations()['delete'], $user, true)->execute(['id' => 7])->isError());
        self::assertFalse($this->toolFor($this->articleOperations()['update'], $user, true)->execute(['id' => 7])->isError());
    }

    public function testASharedControllerIsCheckedForTheComponentTheCallNames(): void
    {
        [$merged] = $this->categoryLists();
        // The helper grants actions on com_content only; the routes also mount the controller for com_contact.
        $user = $this->user(['core.manage']);

        self::assertFalse($this->toolFor($merged, $user, true)->execute(['extension' => 'com_content'])->isError());

        $result = $this->toolFor($merged, $user, false)->execute(['extension' => 'com_contact']);

        self::assertTrue($result->isError());
        self::assertStringContainsString('you may not manage com_contact', $result->getContent()[0]->text);
    }

    public function testAnOperationOfOneContextIsCheckedForTheComponentOfItsRoute(): void
    {
        [, $content, $contact] = $this->categoryLists();
        $user                  = $this->user(['core.manage']);

        self::assertFalse($this->toolFor($content, $user, true)->execute([])->isError());
        self::assertTrue($this->toolFor($contact, $user, false)->execute([])->isError());
    }
}
