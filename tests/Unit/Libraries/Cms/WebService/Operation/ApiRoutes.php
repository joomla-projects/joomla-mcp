<?php

/**
 * @package     Joomla.UnitTest
 * @subpackage  WebService
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Tests\Unit\Libraries\Cms\WebService\Operation;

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
        $getDefaults = ['public' => false] + $defaults;

        return [
            new Route(['GET'], $path, $controller . '.displayList', [], $getDefaults),
            new Route(['GET'], $path . '/:id', $controller . '.displayItem', ['id' => '(\d+)'], $getDefaults),
            new Route(['POST'], $path, $controller . '.add', [], $defaults),
            new Route(['PATCH'], $path . '/:id', $controller . '.edit', ['id' => '(\d+)'], $defaults),
            new Route(['DELETE'], $path . '/:id', $controller . '.delete', ['id' => '(\d+)'], $defaults),
        ];
    }
}
