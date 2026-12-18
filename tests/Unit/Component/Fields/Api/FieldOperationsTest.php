<?php

/**
 * @package     Joomla.UnitTest
 * @subpackage  com_fields
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Tests\Unit\Component\Fields\Api;

use Joomla\CMS\WebService\Operation\OperationCompiler;
use Joomla\CMS\WebService\Operation\OperationDefinition;
use Joomla\Component\Fields\Api\Controller\FieldsController;
use Joomla\Component\Fields\Api\Controller\GroupsController;
use Joomla\Component\Fields\Api\Definition\Resource\FieldGroup;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\ContextMerger;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\OperationArgumentMapper;
use Joomla\Tests\Unit\Libraries\Cms\WebService\Operation\ApiRoutes;
use PHPUnit\Framework\TestCase;

/**
 * Test the operations of the fields and the field groups.
 */
final class FieldOperationsTest extends TestCase
{
    public function testTheContextsOfTheRoutesAreTheValuesOfOneArgument(): void
    {
        $fields = $this->getOperations(FieldsController::class, 'fields');

        self::assertSame('fields.fields.list', $fields[0]->operationId);
        self::assertSame(['com_content.article', 'com_users.user'], $fields[0]->inputSchema['properties']['context']['enum']);
        // The contexts ask for the permission of the component they belong to.
        self::assertSame(['com_content', 'com_users'], $fields[0]->acl['contextComponents']);
    }

    public function testTheGroupsControllerNamesItsResource(): void
    {
        // It shares its name with the groups controller of the users, so the name does not lead to the resource.
        $groups = $this->getOperations(GroupsController::class, 'groups');

        self::assertSame('fields.groups.list', $groups[0]->operationId);
        self::assertSame(FieldGroup::class, $groups[0]->resourceClass);
    }

    public function testANewFieldTakesItsContextFromTheRouteAndCarriesItsOptions(): void
    {
        $create = $this->getOperations(FieldsController::class, 'fields')[2];

        self::assertSame(['context', 'title', 'params'], $create->inputSchema['required']);

        $input = (new OperationArgumentMapper())->map(
            $create,
            ['context' => 'com_users.user', 'title' => 'Nickname', 'params' => ['hint' => '']],
        );

        // The web services take the context of a new record from the route, it is no part of the data.
        self::assertSame('com_users.user', $input->path['context']);
        self::assertArrayNotHasKey('context', $input->body);
        self::assertSame(['hint' => ''], $input->body['params']);
        // The description has no default value in the database, so it is always sent.
        self::assertSame('', $input->body['description']);
    }

    public function testANewGroupTakesItsContextFromTheRoute(): void
    {
        $create = $this->getOperations(GroupsController::class, 'groups')[2];
        $input  = (new OperationArgumentMapper())->map($create, ['context' => 'com_content.article', 'title' => 'Details']);

        self::assertSame(['context', 'title'], $create->inputSchema['required']);
        self::assertSame('com_content.article', $input->path['context']);
        self::assertArrayNotHasKey('context', $input->body);
        self::assertSame('', $input->body['description']);
    }

    public function testAnUpdateDoesNotMoveARecordToTheContextItIsCalledWith(): void
    {
        foreach ([FieldsController::class => 'fields', GroupsController::class => 'groups'] as $controllerClass => $controller) {
            $update = $this->getOperations($controllerClass, $controller)[3];
            $input  = (new OperationArgumentMapper())->map($update, ['context' => 'com_users.user', 'id' => 3, 'title' => 'Changed']);

            self::assertSame(['context', 'id'], $update->inputSchema['required']);
            self::assertSame(['title' => 'Changed'], $input->body);
        }
    }

    /**
     * @param class-string $controllerClass
     *
     * @return list<OperationDefinition> List, get, create, update and delete, each for all contexts
     */
    private function getOperations(string $controllerClass, string $controller): array
    {
        $prefix = $controller === 'groups' ? 'v1/fields/groups/' : 'v1/fields/';
        $routes = array_merge(
            ApiRoutes::createCrudRoutes($prefix . 'content/articles', $controller, ['component' => 'com_fields', 'context' => 'com_content.article']),
            ApiRoutes::createCrudRoutes($prefix . 'users', $controller, ['component' => 'com_fields', 'context' => 'com_users.user']),
        );

        return (new ContextMerger())->merge((new OperationCompiler())->compile($controllerClass, $routes));
    }
}
