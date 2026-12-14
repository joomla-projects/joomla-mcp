<?php

namespace Joomla\Tests\Unit\Libraries\Cms\WebService\Operation;

use Joomla\CMS\WebService\Operation\OperationCompiler;
use Joomla\Component\Categories\Api\Controller\CategoriesController;
use Joomla\Component\Content\Api\Controller\ArticlesController;
use Joomla\Component\Tags\Api\Controller\TagsController;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\OperationArgumentMapper;
use Joomla\Router\Route;
use Joomla\Tests\Unit\Libraries\Cms\WebService\Operation\Fixture\Shop\Controller\ProductsController;
use PHPUnit\Framework\TestCase;

final class OperationCompilerTest extends TestCase
{
    public function testArticleControllerCompilesFiveCrudOperations(): void
    {
        $operations = (new OperationCompiler())->compile(ArticlesController::class, 'com_content');

        self::assertCount(5, $operations);
        self::assertSame(
            [
                'content.articles.list',
                'content.articles.get',
                'content.articles.create',
                'content.articles.update',
                'content.articles.delete',
            ],
            array_column($operations, 'operationId'),
        );
    }

    public function testListOperationUsesJoomlaQueryStringConventions(): void
    {
        $operations = (new OperationCompiler())->compile(ArticlesController::class, 'com_content');
        $list       = $operations[0];

        self::assertSame('author', $list->queryParameters['filter[author]']['argument']);
        self::assertSame('ordering', $list->queryParameters['list[ordering]']['argument']);
        self::assertSame('direction', $list->queryParameters['list[direction]']['argument']);
        self::assertArrayNotHasKey('author', $list->queryParameters);
    }

    public function testEveryListParameterIsOptional(): void
    {
        // The webservices controller reads every list parameter conditionally, so none is mandatory. Ordering and
        // direction must not be required either, even though they carry a default.
        $list = (new OperationCompiler())->compile(ArticlesController::class, 'com_content')[0];

        self::assertArrayHasKey('ordering', $list->inputSchema['properties']);
        self::assertArrayHasKey('direction', $list->inputSchema['properties']);
        self::assertSame([], $list->inputSchema['required'] ?? []);
    }

    public function testPaginationIsAddedGenericallyRatherThanByTheQueryDto(): void
    {
        // Pagination is a framework concern the compiler adds to every list operation, so it appears in the tool
        // input and transport even though ArticleListQuery does not declare limit or offset itself.
        $queryProperties = (new \ReflectionClass(
            \Joomla\Component\Content\Api\Definition\ListQuery\Articles::class,
        ))->getProperties();

        self::assertNotContains('limit', array_map(static fn ($p) => $p->getName(), $queryProperties));

        $list = (new OperationCompiler())->compile(ArticlesController::class, 'com_content')[0];

        self::assertArrayHasKey('limit', $list->inputSchema['properties']);
        self::assertArrayHasKey('offset', $list->inputSchema['properties']);
        self::assertSame('limit', $list->queryParameters['page[limit]']['argument']);
        self::assertSame('offset', $list->queryParameters['page[offset]']['argument']);
    }

    public function testUpdateOperationCombinesIdentifierAndResourceProperties(): void
    {
        $operations = (new OperationCompiler())->compile(ArticlesController::class, 'com_content');
        $update     = $operations[3];

        self::assertSame('PATCH', $update->method);
        self::assertSame('v1/content/articles/:id', $update->path);
        self::assertSame(['id'], $update->inputSchema['required']);
        self::assertArrayHasKey('title', $update->inputSchema['properties']);
        self::assertSame('core.edit', $update->acl['action']);
        self::assertFalse($update->annotations['readOnlyHint']);
    }

    /**
     * @return list<Route>
     */
    private function categoryRoutes(): array
    {
        return [
            new Route(['GET'], 'v1/content/categories', 'categories.displayList', [], ['component' => 'com_categories', 'extension' => 'com_content', 'public' => false]),
            new Route(['POST'], 'v1/content/categories', 'categories.add', [], ['component' => 'com_categories', 'extension' => 'com_content']),
            new Route(['GET'], 'v1/contacts/categories', 'categories.displayList', [], ['component' => 'com_categories', 'extension' => 'com_contact']),
            // A third-party plugin mounts the controller for its own component.
            new Route(['GET'], 'v1/shop/categories', 'categories.displayList', [], ['component' => 'com_categories', 'extension' => 'com_shop']),
            new Route(['GET'], 'v1/content/articles', 'articles.displayList', [], ['component' => 'com_content']),
        ];
    }

    public function testTheRoutesDecideWhichValuesAControllerContextTakes(): void
    {
        $operations = (new OperationCompiler())->compile(CategoriesController::class, 'com_categories', $this->categoryRoutes());

        self::assertCount(5, $operations);

        foreach ($operations as $operation) {
            self::assertContains('extension', $operation->inputSchema['required'], $operation->operationId);
            self::assertSame(
                ['com_content', 'com_contact', 'com_shop'],
                $operation->inputSchema['properties']['extension']['enum'],
            );
            self::assertSame(['com_content', 'com_contact', 'com_shop'], $operation->acl['contextComponents']);
            // The controller itself belongs to com_categories, which is what gets dispatched.
            self::assertSame('com_categories', $operation->acl['component']);
        }

        // The context is not part of the body: the resource reports it but does not accept it.
        self::assertArrayNotHasKey('extension', $operations[2]->requestBodySchema['properties']);
    }

    public function testAControllerNoRouteGivesItsContextToHasNoOperations(): void
    {
        self::assertSame([], (new OperationCompiler())->compile(CategoriesController::class, 'com_categories'));
    }

    public function testTheContextReachesTheRequestLikeARouteDefault(): void
    {
        $operations = (new OperationCompiler())->compile(CategoriesController::class, 'com_categories', $this->categoryRoutes());
        $input      = (new OperationArgumentMapper())->map(
            $operations[3],
            ['extension' => 'com_contact', 'id' => 7, 'title' => 'Renamed'],
        );

        self::assertSame(['id' => 7, 'extension' => 'com_contact'], $input->path);
        self::assertSame(['title' => 'Renamed'], $input->body);
    }

    public function testAControllerWithoutContextIsLeftAlone(): void
    {
        $operation = (new OperationCompiler())->compile(TagsController::class, 'com_tags')[0];

        self::assertSame('tags.tags.list', $operation->operationId);
        self::assertArrayNotHasKey('required', $operation->inputSchema);
        self::assertArrayNotHasKey('contextComponents', $operation->acl);
    }

    public function testAContextValueNoRouteProvidesIsRejected(): void
    {
        $operations = (new OperationCompiler())->compile(CategoriesController::class, 'com_categories', $this->categoryRoutes());

        $this->expectException(\InvalidArgumentException::class);

        (new OperationArgumentMapper())->map($operations[0], ['extension' => 'com_users']);
    }

    public function testAMissingContextValueIsRejected(): void
    {
        $operations = (new OperationCompiler())->compile(CategoriesController::class, 'com_categories', $this->categoryRoutes());

        $this->expectException(\InvalidArgumentException::class);

        (new OperationArgumentMapper())->map($operations[0], []);
    }

    public function testAControllerOutsideTheJoomlaNamespaceIsCompiledForTheComponentItIsRoutedFor(): void
    {
        $operations = (new OperationCompiler())->compile(ProductsController::class, 'com_acmeshop');

        self::assertSame('acmeshop.products.list', $operations[0]->operationId);
        self::assertSame('com_acmeshop', $operations[0]->acl['component']);
        self::assertSame(['title'], $operations[2]->inputSchema['required']);
    }

    public function testTheComponentIsTheNamedOneNotTheOneOfTheNamespace(): void
    {
        $operations = (new OperationCompiler())->compile(ArticlesController::class, 'com_news');

        self::assertSame('news.articles.list', $operations[0]->operationId);
        self::assertSame('com_news', $operations[0]->acl['component']);
    }
}
