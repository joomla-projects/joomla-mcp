<?php

namespace Joomla\Tests\Unit\Component\MCP\Api\Tool;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\MVC\Factory\MVCFactoryInterface;
use Joomla\CMS\WebService\Operation\OperationCompiler;
use Joomla\Component\Categories\Api\Controller\CategoriesController;
use Joomla\Component\Content\Api\Controller\ArticlesController;
use Joomla\Component\MCP\Api\Controller\McpController;
use Joomla\Input\Input;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Dispatcher\WebserviceDispatcher;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\WebserviceTool;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\WebserviceToolProvider;
use Joomla\Router\Route;
use Joomla\Router\Router;
use Joomla\Tests\Unit\Component\MCP\Api\Tool\Fixture\Broken\Controller\OrphansController;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

final class WebserviceToolProviderTest extends TestCase
{
    /**
     * @var array<string, object> The component records the helper held before the test.
     */
    private array $components;

    protected function setUp(): void
    {
        $this->components = $this->componentRecords()->getValue();
        $this->enable(['com_content', 'com_categories', 'com_mcp', 'com_unknown', 'com_broken']);
    }

    protected function tearDown(): void
    {
        $this->componentRecords()->setValue(null, $this->components);
    }

    private function componentRecords(): \ReflectionProperty
    {
        return new \ReflectionProperty(ComponentHelper::class, 'components');
    }

    /**
     * Seeds the component helper, which otherwise reads the extensions table.
     *
     * @param list<string> $components
     */
    private function enable(array $components): void
    {
        $this->componentRecords()->setValue(
            null,
            array_map(static fn () => (object) ['enabled' => 1], array_flip($components)),
        );
    }

    private const CONTROLLERS = [
        'com_content'    => ['articles' => ArticlesController::class],
        'com_categories' => ['categories' => CategoriesController::class],
        'com_mcp'        => ['mcp' => McpController::class],
        'com_broken'     => ['orphans' => OrphansController::class],
    ];

    private function route(string $controller, array $defaults): Route
    {
        return new Route(['GET'], 'v1/irrelevant', $controller, [], $defaults);
    }

    /**
     * The routes of a complete resource, as ApiRouter::createCRUDRoutes() registers them.
     *
     * @return Route[]
     */
    private function crudRoutes(string $controller, array $defaults): array
    {
        return array_map(
            fn (string $task) => $this->route($controller . '.' . $task, $defaults),
            ['displayList', 'displayItem', 'add', 'edit', 'delete'],
        );
    }

    /**
     * @param list<Route> $routes
     *
     * @return list<string>
     */
    private function toolNames(array $routes, ?LoggerInterface $logger = null): array
    {
        // Each component hands out its API controllers through its MVC factory, as the API dispatcher expects.
        $factory = $this->createStub(MVCFactoryInterface::class);
        $factory->method('createController')->willReturnCallback(
            static function (string $name, string $prefix, array $config) {
                $class = self::CONTROLLERS[$config['option']][$name] ?? null;

                return $class === null ? null : (new \ReflectionClass($class))->newInstanceWithoutConstructor();
            },
        );

        $component = $this->createStub(MVCComponent::class);
        $component->method('getMVCFactory')->willReturn($factory);

        $application = $this->createStub(CMSApplicationInterface::class);
        $application->method('bootComponent')->willReturn($component);
        $application->method('getInput')->willReturn(new Input([]));

        $provider = new WebserviceToolProvider(
            new OperationCompiler(),
            new WebserviceDispatcher(),
            $application,
            new Router($routes),
            $logger ?? new NullLogger(),
        );

        return array_map(
            static fn (WebserviceTool $tool) => $tool->getName(),
            $provider->getTools(),
        );
    }

    public function testItOffersTheControllersTheRoutesLeadTo(): void
    {
        $names = $this->toolNames([
            ...$this->crudRoutes('articles', ['component' => 'com_content']),
            ...$this->crudRoutes('categories', ['component' => 'com_categories', 'extension' => 'com_content']),
        ]);

        self::assertCount(10, $names);
        self::assertContains('content.articles.list', $names);
        self::assertContains('categories.categories.delete', $names);
    }

    public function testOnlyTheRoutedTasksOfAControllerAreOffered(): void
    {
        $names = $this->toolNames([
            $this->route('articles.displayList', ['component' => 'com_content']),
            $this->route('articles.edit', ['component' => 'com_content']),
        ]);

        self::assertSame(['content.articles.list', 'content.articles.update'], $names);
    }

    public function testAControllerNoRouteLeadsToIsNotOffered(): void
    {
        $names = $this->toolNames($this->crudRoutes('articles', ['component' => 'com_content']));

        self::assertCount(5, $names);
        self::assertNotContains('categories.categories.list', $names);
    }

    public function testADisabledComponentIsNotOffered(): void
    {
        $this->enable(['com_categories']);

        $names = $this->toolNames([
            ...$this->crudRoutes('articles', ['component' => 'com_content']),
            ...$this->crudRoutes('categories', ['component' => 'com_categories', 'extension' => 'com_content']),
        ]);

        self::assertSame(
            ['categories.categories.list', 'categories.categories.get', 'categories.categories.create', 'categories.categories.update', 'categories.categories.delete'],
            $names,
        );
    }

    public function testRoutesToControllersThatAreNotResourcesAreSkipped(): void
    {
        // The MCP endpoint is routed to but describes no operations; com_unknown has no such controller.
        self::assertSame([], $this->toolNames([
            $this->route('mcp.handle', ['component' => 'com_mcp']),
            $this->route('items.displayList', ['component' => 'com_unknown']),
        ]));
    }

    public function testAControllerThatCannotBeCompiledIsSkippedAndReported(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())->method('warning')->with(
            self::stringContains('Ignoring the orphans controller of com_broken'),
        );

        $names = $this->toolNames(
            [
                $this->route('orphans.displayList', ['component' => 'com_broken']),
                ...$this->crudRoutes('articles', ['component' => 'com_content']),
            ],
            $logger,
        );

        self::assertCount(5, $names);
        self::assertContains('content.articles.list', $names);
    }
}
