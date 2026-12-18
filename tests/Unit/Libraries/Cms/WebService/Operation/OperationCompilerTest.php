<?php

namespace Joomla\Tests\Unit\Libraries\Cms\WebService\Operation;

use Joomla\CMS\WebService\Operation\OperationCompiler;
use Joomla\CMS\WebService\Operation\OperationType;
use Joomla\Component\Categories\Api\Controller\CategoriesController;
use Joomla\Component\Content\Api\Controller\ArticlesController;
use Joomla\Component\Menus\Api\Controller\ItemsController;
use Joomla\Component\Modules\Api\Controller\ModulesController;
use Joomla\Component\Tags\Api\Controller\TagsController;
use Joomla\Component\Users\Api\Controller\LevelsController;
use Joomla\Component\Users\Api\Controller\UsersController;
use Joomla\Router\Route;
use Joomla\Tests\Unit\Libraries\Cms\WebService\Operation\Fixture\Shop\Controller\ProductsController;
use PHPUnit\Framework\TestCase;

final class OperationCompilerTest extends TestCase
{
    public function testArticleControllerCompilesFiveCrudOperations(): void
    {
        $operations = (new OperationCompiler())->compile(ArticlesController::class, ApiRoutes::createCrudRoutes('v1/content/articles', 'articles', ['component' => 'com_content']));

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
        $operations = (new OperationCompiler())->compile(ArticlesController::class, ApiRoutes::createCrudRoutes('v1/content/articles', 'articles', ['component' => 'com_content']));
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
        $list = (new OperationCompiler())->compile(ArticlesController::class, ApiRoutes::createCrudRoutes('v1/content/articles', 'articles', ['component' => 'com_content']))[0];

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

        $list = (new OperationCompiler())->compile(ArticlesController::class, ApiRoutes::createCrudRoutes('v1/content/articles', 'articles', ['component' => 'com_content']))[0];

        self::assertArrayHasKey('limit', $list->inputSchema['properties']);
        self::assertArrayHasKey('offset', $list->inputSchema['properties']);
        self::assertSame('limit', $list->queryParameters['page[limit]']['argument']);
        self::assertSame('offset', $list->queryParameters['page[offset]']['argument']);
    }

    public function testUpdateOperationCombinesIdentifierAndResourceProperties(): void
    {
        $operations = (new OperationCompiler())->compile(ArticlesController::class, ApiRoutes::createCrudRoutes('v1/content/articles', 'articles', ['component' => 'com_content']));
        $update     = $operations[3];

        self::assertSame('PATCH', $update->method);
        self::assertSame('v1/content/articles/:id', $update->path);
        self::assertSame(['id'], $update->inputSchema['required']);
        self::assertArrayHasKey('title', $update->inputSchema['properties']);
        self::assertSame('core.edit', $update->acl['action']);
        self::assertSame('(\d+)', $update->pathParameters['id']['rule']);
        self::assertSame('id', $update->acl['resourceParameter']);
    }

    /**
     * @return list<Route>
     */
    private function categoryRoutes(): array
    {
        return [
            new Route(['GET'], 'v1/content/categories', 'categories.displayList', [], ['component' => 'com_categories', 'extension' => 'com_content', 'public' => false]),
            new Route(['POST'], 'v1/content/categories', 'categories.add', [], ['component' => 'com_categories', 'extension' => 'com_content']),
            new Route(['GET'], 'v1/content/categories/:id', 'categories.displayItem', ['id' => '(\d+)'], ['component' => 'com_categories', 'extension' => 'com_content']),
            new Route(['PATCH'], 'v1/content/categories/:id', 'categories.edit', ['id' => '(\d+)'], ['component' => 'com_categories', 'extension' => 'com_content']),
            new Route(['DELETE'], 'v1/content/categories/:id', 'categories.delete', ['id' => '(\d+)'], ['component' => 'com_categories', 'extension' => 'com_content']),
            new Route(['GET'], 'v1/contacts/categories', 'categories.displayList', [], ['component' => 'com_categories', 'extension' => 'com_contact']),
            // A third-party plugin mounts the controller for its own component.
            new Route(['GET'], 'v1/shop/categories', 'categories.displayList', [], ['component' => 'com_categories', 'extension' => 'com_shop']),
            new Route(['GET'], 'v1/content/articles', 'articles.displayList', [], ['component' => 'com_content']),
        ];
    }

    public function testEachRouteOfAContextIsAnOperationOfItsOwn(): void
    {
        $operations = (new OperationCompiler())->compile(CategoriesController::class, $this->categoryRoutes());

        self::assertSame(
            [
                'categories.categories.list.com_content',
                'categories.categories.create.com_content',
                'categories.categories.get.com_content',
                'categories.categories.update.com_content',
                'categories.categories.delete.com_content',
                'categories.categories.list.com_contact',
                'categories.categories.list.com_shop',
            ],
            array_map(static fn ($operation) => $operation->operationId, $operations),
        );

        $contacts = $operations[5];

        // The routes share the name of the operation and differ in what they serve.
        self::assertSame('categories.categories.list', $contacts->name);
        self::assertSame('v1/contacts/categories', $contacts->path);
        self::assertSame(['extension' => 'com_contact'], $contacts->context);
        self::assertSame(['com_contact'], $contacts->acl['contextComponents']);
        // The controller itself belongs to com_categories, which is what gets dispatched.
        self::assertSame('com_categories', $contacts->acl['component']);

        // The path says which context is meant, so it is neither an argument nor part of the body.
        self::assertArrayNotHasKey('extension', $contacts->inputSchema['properties']);
        self::assertArrayNotHasKey('extension', $operations[1]->requestBodySchema['properties']);
    }

    public function testARouteThatDoesNotNameTheContextOfItsControllerIsNoOperation(): void
    {
        $routes = ApiRoutes::createCrudRoutes('v1/categories', 'categories', ['component' => 'com_categories']);

        self::assertSame([], (new OperationCompiler())->compile(CategoriesController::class, $routes));
    }

    public function testAControllerWithoutContextIsLeftAlone(): void
    {
        $operation = (new OperationCompiler())->compile(TagsController::class, ApiRoutes::createCrudRoutes('v1/tags', 'tags', ['component' => 'com_tags']))[0];

        self::assertSame('tags.tags.list', $operation->operationId);
        self::assertSame('tags.tags.list', $operation->name);
        self::assertSame([], $operation->context);
        self::assertArrayNotHasKey('required', $operation->inputSchema);
        self::assertArrayNotHasKey('contextComponents', $operation->acl);
    }

    public function testAControllerOutsideTheJoomlaNamespaceIsCompiledForTheComponentItIsRoutedFor(): void
    {
        $operations = (new OperationCompiler())->compile(ProductsController::class, ApiRoutes::createCrudRoutes('v1/acmeshop/products', 'products', ['component' => 'com_acmeshop']));

        self::assertSame('acmeshop.products.list', $operations[0]->operationId);
        self::assertSame('com_acmeshop', $operations[0]->acl['component']);
        self::assertSame(['title'], $operations[2]->inputSchema['required']);
    }

    public function testTheComponentIsTheNamedOneNotTheOneOfTheNamespace(): void
    {
        $operations = (new OperationCompiler())->compile(ArticlesController::class, ApiRoutes::createCrudRoutes('v1/news/articles', 'articles', ['component' => 'com_news']));

        self::assertSame('news.articles.list', $operations[0]->operationId);
        self::assertSame('com_news', $operations[0]->acl['component']);
    }

    public function testOnlyRoutedOperationsAreCompiled(): void
    {
        $defaults = ['component' => 'com_content'];
        $routes   = [
            new Route(['GET'], 'v1/content/articles', 'articles.displayList', [], $defaults),
            new Route(['GET'], 'v1/content/articles/:id', 'articles.displayItem', ['id' => '(\d+)'], $defaults),
            new Route(['PATCH'], 'v1/content/articles/:id', 'articles.edit', ['id' => '(\d+)'], $defaults),
            // Routes to another controller or component say nothing about this one.
            new Route(['POST'], 'v1/content/categories', 'categories.add', [], $defaults),
            new Route(['DELETE'], 'v1/news/articles/:id', 'articles.delete', ['id' => '(\d+)'], ['component' => 'com_news']),
        ];

        $operations = (new OperationCompiler())->compile(ArticlesController::class, $routes);

        self::assertSame(
            ['content.articles.list', 'content.articles.get', 'content.articles.update'],
            array_map(static fn ($operation) => $operation->operationId, $operations),
        );
    }

    public function testWithoutRoutesThereAreNoOperations(): void
    {
        self::assertSame([], (new OperationCompiler())->compile(ArticlesController::class, []));
    }

    public function testATaskTheApiControllerDoesNotKnowIsNoOperation(): void
    {
        $defaults = ['component' => 'com_content'];
        $routes   = [
            new Route(['GET'], 'v1/content/articles', 'articles.displayList', [], $defaults),
            new Route(['POST'], 'v1/content/articles/:id/export', 'articles.export', ['id' => '(\d+)'], $defaults),
        ];

        $operations = (new OperationCompiler())->compile(ArticlesController::class, $routes);

        self::assertCount(1, $operations);
        self::assertSame('content.articles.list', $operations[0]->operationId);
    }

    public function testMethodPathAndVisibilityAreThoseOfTheRoute(): void
    {
        $routes = [
            new Route(['GET'], 'v1/blog/posts', 'articles.displayList', [], ['component' => 'com_content', 'public' => true]),
            new Route(['PUT'], 'v1/blog/posts/:id', 'articles.edit', ['id' => '(\d+)'], ['component' => 'com_content']),
        ];

        [$list, $update] = (new OperationCompiler())->compile(ArticlesController::class, $routes);

        self::assertSame('v1/blog/posts', $list->path);
        self::assertTrue($list->public);
        self::assertSame('PUT', $update->method);
        self::assertSame('v1/blog/posts/:id', $update->path);
        self::assertFalse($update->public);
        self::assertSame(['id'], array_keys($update->pathParameters));
    }

    public function testAPasswordIsAcceptedButNeverReported(): void
    {
        [, $get, $create, $update] = (new OperationCompiler())->compile(UsersController::class, ApiRoutes::createCrudRoutes('v1/users', 'users', ['component' => 'com_users']));

        self::assertArrayHasKey('password', $create->inputSchema['properties']);
        self::assertArrayHasKey('password', $update->inputSchema['properties']);
        self::assertNotContains('password', $create->inputSchema['required']);

        foreach ([$get, $create, $update] as $operation) {
            self::assertArrayNotHasKey('password', $operation->outputSchema['properties'], $operation->operationId);
        }

        // Groups are written as a list of identifiers and read as an object keyed by identifier.
        self::assertContains(
            ['type' => 'array', 'items' => ['type' => 'integer']],
            $create->inputSchema['properties']['groups']['anyOf'],
        );
        self::assertContains('groups', $create->inputSchema['required']);
    }

    public function testTheGroupsOfALevelAreAListOrTheStoredJson(): void
    {
        [$list, $get] = (new OperationCompiler())->compile(LevelsController::class, ApiRoutes::createCrudRoutes('v1/users/levels', 'levels', ['component' => 'com_users']));

        self::assertArrayHasKey('anyOf', $get->outputSchema['properties']['rules']);
        self::assertSame('users.levels.list', $list->operationId);
    }

    public function testAControllerMountedForBothApplicationsIsAnOperationForEach(): void
    {
        $routes = [
            ...ApiRoutes::createCrudRoutes('v1/menus/site/items', 'items', ['component' => 'com_menus', 'client_id' => 0]),
            ...ApiRoutes::createCrudRoutes('v1/menus/administrator/items', 'items', ['component' => 'com_menus', 'client_id' => 1]),
        ];

        $operations = (new OperationCompiler())->compile(ItemsController::class, $routes);

        self::assertCount(10, $operations);
        self::assertSame('menus.items.list.0', $operations[0]->operationId);
        self::assertSame(['client_id' => 0], $operations[0]->context);
        self::assertSame('menus.items.list.1', $operations[5]->operationId);
        self::assertSame('v1/menus/administrator/items', $operations[5]->path);
        // The application is no component, so it grants nothing by itself.
        self::assertArrayNotHasKey('contextComponents', $operations[5]->acl);
    }

    public function testAnUpdateRequiresWhatItsDefinitionAsksFor(): void
    {
        $routes = ApiRoutes::createCrudRoutes('v1/modules/site', 'modules', ['component' => 'com_modules', 'client_id' => 0]);
        $update = (new OperationCompiler())->compile(ModulesController::class, $routes)[3];

        // The web service refuses an update of a module that does not name its options.
        self::assertSame(['id', 'params'], $update->inputSchema['required']);
        self::assertSame(['params'], $update->requestBodySchema['required']);
    }

    public function testAnOperationSaysWhatItDoesWithoutItsMethod(): void
    {
        $routes = ApiRoutes::createCrudRoutes('v1/menus/site/items', 'items', ['component' => 'com_menus', 'client_id' => 0]);

        [$list, $read, $create, $update, $delete] = (new OperationCompiler())->compile(ItemsController::class, $routes);

        // A transport reads these instead of concluding them from the HTTP method.
        self::assertSame([true, false, true], [$list->readOnly, $list->destructive, $list->idempotent]);
        self::assertSame([true, false, true], [$read->readOnly, $read->destructive, $read->idempotent]);
        self::assertSame([false, false, false], [$create->readOnly, $create->destructive, $create->idempotent]);
        self::assertSame([false, false, false], [$update->readOnly, $update->destructive, $update->idempotent]);
        self::assertSame([false, true, true], [$delete->readOnly, $delete->destructive, $delete->idempotent]);

        self::assertNull($list->requestType);
        self::assertSame(OperationType::CREATE, $create->requestType);
        self::assertSame(OperationType::UPDATE, $update->requestType);
        self::assertNull($delete->requestType);
    }
}
