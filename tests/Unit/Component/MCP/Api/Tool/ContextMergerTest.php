<?php

/**
 * @package     Joomla.UnitTest
 * @subpackage  com_mcp
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Tests\Unit\Component\MCP\Api\Tool;

use Joomla\CMS\WebService\Operation\OperationCompiler;
use Joomla\CMS\WebService\Operation\OperationDefinition;
use Joomla\Component\Categories\Api\Controller\CategoriesController;
use Joomla\Component\Tags\Api\Controller\TagsController;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\ContextMerger;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\OperationArgumentMapper;
use Joomla\Router\Route;
use Joomla\Tests\Unit\Libraries\Cms\WebService\Operation\ApiRoutes;
use PHPUnit\Framework\TestCase;

final class ContextMergerTest extends TestCase
{
    /**
     * The operations of a controller three web services plugins mount, one of them completely.
     *
     * @return list<OperationDefinition>
     */
    private function mergedCategoryOperations(): array
    {
        $routes = [
            ...ApiRoutes::createCrudRoutes('v1/content/categories', 'categories', ['component' => 'com_categories', 'extension' => 'com_content']),
            new Route(['GET'], 'v1/contacts/categories', 'categories.displayList', [], ['component' => 'com_categories', 'extension' => 'com_contact']),
            // A third-party plugin mounts the controller for its own component.
            new Route(['GET'], 'v1/shop/categories', 'categories.displayList', [], ['component' => 'com_categories', 'extension' => 'com_shop']),
        ];

        return (new ContextMerger())->merge((new OperationCompiler())->compile(CategoriesController::class, $routes));
    }

    public function testOperationsThatDifferInTheirContextBecomeOne(): void
    {
        $operations = $this->mergedCategoryOperations();

        self::assertSame(
            [
                'categories.categories.list',
                'categories.categories.get',
                'categories.categories.create',
                'categories.categories.update',
                'categories.categories.delete',
            ],
            array_map(static fn ($operation) => $operation->operationId, $operations),
        );

        foreach ($operations as $operation) {
            self::assertContains('extension', $operation->inputSchema['required'], $operation->operationId);
            self::assertSame([], $operation->context);
            // The controller itself belongs to com_categories, which is what gets dispatched.
            self::assertSame('com_categories', $operation->acl['component']);
        }
    }

    public function testTheContextTakesTheValuesTheRoutesToTheTaskProvide(): void
    {
        [$list, $get] = $this->mergedCategoryOperations();

        self::assertSame(['com_content', 'com_contact', 'com_shop'], $list->inputSchema['properties']['extension']['enum']);
        self::assertSame(['com_content', 'com_contact', 'com_shop'], $list->acl['contextComponents']);

        // Only one of the plugins routes to a single category.
        self::assertSame(['com_content'], $get->inputSchema['properties']['extension']['enum']);
        self::assertSame(['com_content'], $get->acl['contextComponents']);
        self::assertSame(['extension', 'id'], $get->inputSchema['required']);
    }

    public function testTheContextIsNotPartOfTheBody(): void
    {
        $create = $this->mergedCategoryOperations()[2];

        self::assertArrayHasKey('extension', $create->inputSchema['properties']);
        self::assertArrayNotHasKey('extension', $create->requestBodySchema['properties']);
    }

    public function testTheContextReachesTheRequestLikeARouteDefault(): void
    {
        $input = (new OperationArgumentMapper())->map(
            $this->mergedCategoryOperations()[3],
            ['extension' => 'com_content', 'id' => 7, 'title' => 'Renamed'],
        );

        self::assertSame(['id' => 7, 'extension' => 'com_content'], $input->path);
        self::assertSame(['title' => 'Renamed'], $input->body);
    }

    public function testAContextValueNoRouteProvidesIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new OperationArgumentMapper())->map($this->mergedCategoryOperations()[0], ['extension' => 'com_users']);
    }

    public function testAMissingContextValueIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new OperationArgumentMapper())->map($this->mergedCategoryOperations()[0], []);
    }

    public function testAnOperationWithoutContextIsLeftAlone(): void
    {
        $operations = (new OperationCompiler())->compile(
            TagsController::class,
            ApiRoutes::createCrudRoutes('v1/tags', 'tags', ['component' => 'com_tags']),
        );

        self::assertSame($operations, (new ContextMerger())->merge($operations));
    }
}
