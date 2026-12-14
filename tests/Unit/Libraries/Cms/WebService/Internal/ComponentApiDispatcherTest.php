<?php

namespace Joomla\Tests\Unit\Libraries\Cms\WebService\Internal;

use Joomla\CMS\WebService\Operation\OperationCompiler;
use Joomla\Component\Categories\Api\Controller\CategoriesController;
use Joomla\Component\Content\Api\Controller\ArticlesController;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Dispatcher\WebserviceDispatcher;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\OperationInput;
use Joomla\Router\Route;
use Joomla\Tests\Unit\Libraries\Cms\WebService\Operation\ApiRoutes;
use PHPUnit\Framework\TestCase;

final class ComponentApiDispatcherTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function sourceFor(int $operationIndex, OperationInput $input): array
    {
        $operation = (new OperationCompiler())->compile(ArticlesController::class, ApiRoutes::createCrudRoutes('v1/content/articles', 'articles', ['component' => 'com_content']))[$operationIndex];
        $method    = new \ReflectionMethod(WebserviceDispatcher::class, 'requestSource');

        return $method->invoke(
            new WebserviceDispatcher(),
            $operation,
            $input,
            'com_content',
        );
    }

    public function testTheTaskReachesTheControllerUnprefixed(): void
    {
        $source = $this->sourceFor(0, new OperationInput([], [], []));

        // BaseController::execute() matches against its task map. A "articles.displayList" task misses it and falls
        // back to __default, which is display(), rather than running the operation.
        self::assertSame('articles', $source['controller']);
        self::assertSame('displayList', $source['task']);
    }

    public function testTheUpdateTaskIsAlsoUnprefixed(): void
    {
        $source = $this->sourceFor(3, new OperationInput(['id' => 7], [], ['title' => 'Changed']));

        self::assertSame('articles', $source['controller']);
        self::assertSame('edit', $source['task']);
        self::assertSame(7, $source['id']);
        self::assertSame(['title' => 'Changed'], $source['data']);
    }

    public function testTheComponentAndFormatAreDeclared(): void
    {
        $source = $this->sourceFor(0, new OperationInput([], [], []));

        self::assertSame('com_content', $source['option']);
        self::assertSame('jsonapi', $source['format']);
    }

    public function testTheDispatchersAreToldTheRouteOfTheOperation(): void
    {
        $operation = (new OperationCompiler())->compile(ArticlesController::class, ApiRoutes::createCrudRoutes('v1/content/articles', 'articles', ['component' => 'com_content']))[1];
        $method    = new \ReflectionMethod(WebserviceDispatcher::class, 'createActiveRoute');
        $route     = $method->invoke(
            new WebserviceDispatcher(),
            $operation,
            new OperationInput(['id' => 7, 'extension' => 'com_contact'], [], []),
            'com_categories',
        );

        // The dispatchers of the web services decide on access by these values.
        self::assertSame('com_categories', $route->get('vars.component'));
        self::assertSame('com_contact', $route->get('vars.extension'));
        self::assertSame($operation->public, $route->get('vars.public'));
        self::assertSame(7, $route->get('vars.id'));
    }

    public function testAPathValueCannotMakeARoutePublic(): void
    {
        $operation = (new OperationCompiler())->compile(ArticlesController::class, ApiRoutes::createCrudRoutes('v1/content/articles', 'articles', ['component' => 'com_content']))[3];
        $method    = new \ReflectionMethod(WebserviceDispatcher::class, 'createActiveRoute');
        $route     = $method->invoke(
            new WebserviceDispatcher(),
            $operation,
            new OperationInput(['id' => 7, 'public' => true, 'component' => 'com_other'], [], []),
            'com_content',
        );

        self::assertFalse($route->get('vars.public'));
        self::assertSame('com_content', $route->get('vars.component'));
    }

    public function testTheContextOfAnOperationIsPartOfItsRoute(): void
    {
        // An operation of one route carries its context itself; a merged one gets it from the caller.
        $routes    = [new Route(['GET'], 'v1/contacts/categories', 'categories.displayList', [], ['component' => 'com_categories', 'extension' => 'com_contact'])];
        $operation = (new OperationCompiler())->compile(CategoriesController::class, $routes)[0];
        $method    = new \ReflectionMethod(WebserviceDispatcher::class, 'createActiveRoute');
        $route     = $method->invoke(new WebserviceDispatcher(), $operation, new OperationInput([], [], []), 'com_categories');

        self::assertSame('com_contact', $route->get('vars.extension'));
    }
}
