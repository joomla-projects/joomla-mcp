<?php

/**
 * @package     Joomla.UnitTest
 * @subpackage  WebService
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Tests\Unit\Libraries\Cms\WebService\Operation;

use Joomla\CMS\Router\ApiRouter;
use Joomla\Router\Route;

/**
 * Builds the routes a web services plugin registers for a controller.
 *
 * @since  __DEPLOY_VERSION__
 */
final class ApiRoutes
{
    /**
     * The routes of a complete resource, as ApiRouter::createCRUDRoutes() registers them.
     *
     * @param string               $path        The path of the collection, such as v1/content/articles
     * @param string               $controller  The name of the controller, such as articles
     * @param array<string, mixed> $defaults    The defaults of the routes; they name the component
     *
     * @return Route[]
     *
     * @since  __DEPLOY_VERSION__
     */
    public static function createCrudRoutes(string $path, string $controller, array $defaults): array
    {
        // The constructor requires an application, which createCRUDRoutes() does not use.
        $router = (new \ReflectionClass(ApiRouter::class))->newInstanceWithoutConstructor();
        $router->createCRUDRoutes($path, $controller, $defaults);

        return $router->getRoutes();
    }
}
