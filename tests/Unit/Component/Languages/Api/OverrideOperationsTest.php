<?php

/**
 * @package     Joomla.UnitTest
 * @subpackage  com_languages
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Tests\Unit\Component\Languages\Api;

use Joomla\CMS\WebService\Operation\OperationCompiler;
use Joomla\CMS\WebService\Operation\OperationDefinition;
use Joomla\Component\Languages\Api\Controller\OverridesController;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\ContextMerger;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\OperationArgumentMapper;
use Joomla\Router\Route;
use PHPUnit\Framework\TestCase;

/**
 * Test the operations of the language overrides.
 */
final class OverrideOperationsTest extends TestCase
{
    public function testOverridesAreReadForEveryApplicationAndLanguage(): void
    {
        $operations = $this->getOperations();

        self::assertSame('languages.overrides.list', $operations[0]->operationId);
        self::assertSame(['site', 'administrator'], $operations[0]->inputSchema['properties']['app']['enum']);
        self::assertSame(['en-GB', 'de-DE'], $operations[0]->inputSchema['properties']['lang_code']['enum']);

        // The constant is the identifier, not a number.
        self::assertSame('languages.overrides.get', $operations[1]->operationId);
        self::assertSame('string', $operations[1]->inputSchema['properties']['id']['type']);
        self::assertSame(['id', 'value'], array_keys($operations[1]->outputSchema['properties']));
    }

    public function testOverridesAreWrittenForEveryApplicationAndLanguage(): void
    {
        $operations = $this->getOperations();

        self::assertSame(
            [
                'languages.overrides.list',
                'languages.overrides.get',
                'languages.overrides.create',
                'languages.overrides.update',
                'languages.overrides.delete',
            ],
            array_column($operations, 'operationId'),
        );

        foreach ([2, 3, 4] as $index) {
            self::assertSame(['site', 'administrator'], $operations[$index]->inputSchema['properties']['app']['enum']);
            self::assertSame(['en-GB', 'de-DE'], $operations[$index]->inputSchema['properties']['lang_code']['enum']);
        }
    }

    public function testANewOverrideNamesItsConstantAndItsText(): void
    {
        $create = $this->getOperations()[2];
        $input  = (new OperationArgumentMapper())->map(
            $create,
            ['app' => 'site', 'lang_code' => 'de-DE', 'key' => 'JLOGIN', 'override' => 'Anmelden'],
        );

        self::assertSame(['app', 'lang_code', 'key', 'override'], $create->inputSchema['required']);
        self::assertSame(['app' => 'site', 'lang_code' => 'de-DE'], $input->path);
        self::assertSame(['key' => 'JLOGIN', 'override' => 'Anmelden'], $input->body);
    }

    public function testAnUpdateNamesTheOverrideByItsConstantAndChangesWhatItNames(): void
    {
        $update = $this->getOperations()[3];
        $input  = (new OperationArgumentMapper())->map(
            $update,
            ['app' => 'administrator', 'lang_code' => 'en-GB', 'id' => 'JLOGIN', 'override' => 'Sign in'],
        );

        self::assertSame(['app', 'lang_code', 'id'], $update->inputSchema['required']);
        self::assertSame('string', $update->inputSchema['properties']['id']['type']);
        self::assertEquals(['app' => 'administrator', 'lang_code' => 'en-GB', 'id' => 'JLOGIN'], $input->path);
        self::assertSame(['override' => 'Sign in'], $input->body);
    }

    /**
     * @return list<OperationDefinition> The operations for all applications and languages
     */
    private function getOperations(): array
    {
        $routes = [];

        foreach (['en-GB', 'de-DE'] as $language) {
            foreach (['site', 'administrator'] as $application) {
                $path     = 'v1/languages/overrides/' . $application . '/' . $language;
                $defaults = ['component' => 'com_languages', 'lang_code' => $language, 'app' => $application];
                $rule     = ['id' => '([A-Z0-9_]+)'];

                $routes[] = new Route(['GET'], $path, 'overrides.displayList', [], ['public' => false] + $defaults);
                $routes[] = new Route(['GET'], $path . '/:id', 'overrides.displayItem', $rule, ['public' => false] + $defaults);
                $routes[] = new Route(['POST'], $path, 'overrides.add', [], $defaults);
                $routes[] = new Route(['PATCH'], $path . '/:id', 'overrides.edit', $rule, $defaults);
                $routes[] = new Route(['DELETE'], $path . '/:id', 'overrides.delete', $rule, $defaults);
            }
        }

        return (new ContextMerger())->merge((new OperationCompiler())->compile(OverridesController::class, $routes));
    }
}
