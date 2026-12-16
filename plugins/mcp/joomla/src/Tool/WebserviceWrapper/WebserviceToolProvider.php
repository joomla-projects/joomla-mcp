<?php

/**
 * Joomla! Content Management System
 *
 * @copyright  (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\MVC\Factory\MVCFactoryServiceInterface;
use Joomla\CMS\WebService\Operation\Attribute\ResourceOperations;
use Joomla\CMS\WebService\Operation\OperationCompiler;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Dispatcher\WebserviceDispatcher;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\ContextMerger;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\OperationResultMapper;
use Joomla\Router\Route;
use Joomla\Router\Router;
use Psr\Log\LoggerInterface;
use Psr\Log\NullLogger;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Creates the MCP tools for the API controllers the registered routes lead to.
 *
 * The routes name the controllers that are reachable, by component and controller name, and what a shared
 * controller serves. Each controller is obtained the way the API dispatcher obtains it, from the MVC factory of its
 * component, so no naming convention is assumed. The ones carrying the ResourceOperations attribute are compiled
 * into tools. A controller of a third-party component is offered the same way as one of the core, as soon as a web
 * services plugin routes to it.
 *
 * @since  __DEPLOY_VERSION__
 */
final class WebserviceToolProvider
{
    public function __construct(
        private readonly OperationCompiler $compiler,
        private readonly WebserviceDispatcher $dispatcher,
        private readonly CMSApplicationInterface $application,
        private readonly Router $router,
        private readonly LoggerInterface $logger = new NullLogger(),
        private readonly ContextMerger $contextMerger = new ContextMerger(),
        private readonly OperationResultMapper $resultMapper = new OperationResultMapper(),
    ) {
    }

    /**
     * @return list<WebserviceTool>
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getTools(): array
    {
        // The web services plugins have registered their routes with the router by the time tools are asked for.
        $controllers = [];
        $tools       = [];

        foreach ($this->router->getRoutes() as $route) {
            $component = $route->getDefaults()['component'] ?? null;
            $name      = explode('.', (string) $route->getController(), 2)[0];

            if (\is_string($component) && $name !== '') {
                $controllers[$component][$name][] = $route;
            }
        }

        foreach ($controllers as $component => $names) {
            foreach ($names as $name => $routes) {
                // A component that describes its controller wrongly loses its own tools, not everybody else's.
                try {
                    $tools = [...$tools, ...$this->getControllerTools($component, $name, $routes)];
                } catch (\Throwable $e) {
                    $this->logger->warning(
                        \sprintf('MCP: Ignoring the %s controller of %s: %s', $name, $component, $e->getMessage()),
                    );
                }
            }
        }

        return $tools;
    }

    /**
     * Creates the tools for one routed controller.
     *
     * @param Route[] $routes  The routes that lead to the controller
     *
     * @return list<WebserviceTool>
     *
     * @since  __DEPLOY_VERSION__
     */
    private function getControllerTools(string $component, string $name, array $routes): array
    {
        $class = $this->getControllerClass($component, $name);

        if ($class === null || (new \ReflectionClass($class))->getAttributes(ResourceOperations::class) === []) {
            return [];
        }

        $tools = [];

        // The API has one operation for each route. A tool takes the context of a controller as an argument instead.
        foreach ($this->contextMerger->merge($this->compiler->compile($class, $routes)) as $operation) {
            if (!$operation->exposeToMcp) {
                continue;
            }

            $tools[] = new WebserviceTool($operation, $this->dispatcher, resultMapper: $this->resultMapper);
        }

        return $tools;
    }

    /**
     * Asks the MVC factory of a component for the API controller a route names.
     *
     * @return class-string|null Null when the component is disabled or has no such controller.
     *
     * @since  __DEPLOY_VERSION__
     */
    private function getControllerClass(string $component, string $name): ?string
    {
        if (!ComponentHelper::isEnabled($component)) {
            return null;
        }

        $extension = $this->application->bootComponent($component);

        if (!$extension instanceof MVCFactoryServiceInterface) {
            return null;
        }

        // The factory only hands out instances, and it is the one that knows the namespace of the component.
        $controller = $extension->getMVCFactory()->createController(
            $name,
            'Api',
            ['option' => $component, 'name' => $name],
            $this->application,
            $this->application->getInput(),
        );

        return $controller === null ? null : $controller::class;
    }
}
