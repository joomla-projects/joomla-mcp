<?php

/**
 * @package     Joomla.UnitTest
 * @subpackage  Fields
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Tests\Unit\Plugin\Fields;

use Joomla\Component\Fields\Administrator\Plugin\FieldsPlugin;
use Joomla\Plugin\Fields\Calendar\Extension\Calendar;
use Joomla\Plugin\Fields\Checkboxes\Extension\Checkboxes;
use Joomla\Plugin\Fields\Integer\Extension\Integer;
use Joomla\Plugin\Fields\ListField\Extension\ListPlugin;
use Joomla\Plugin\Fields\Media\Extension\Media;
use Joomla\Plugin\Fields\Note\Extension\Note;
use Joomla\Plugin\Fields\Number\Extension\Number;
use Joomla\Plugin\Fields\Radio\Extension\Radio;
use Joomla\Plugin\Fields\SQL\Extension\SQL;
use Joomla\Plugin\Fields\Subform\Extension\Subform;
use Joomla\Plugin\Fields\Text\Extension\Text;
use Joomla\Plugin\Fields\Url\Extension\Url;
use Joomla\Plugin\Fields\User\Extension\User;
use Joomla\Plugin\Fields\UsergroupList\Extension\UsergroupList;
use Joomla\Registry\Registry;
use Joomla\Tests\Unit\UnitTestCase;

/**
 * Test what the plugins of the custom fields say about the value they store.
 */
final class ResourceSchemaTest extends UnitTestCase
{
    private const OPTIONS = ['options' => ['options0' => ['name' => 'Red', 'value' => 'r'], 'options1' => ['name' => 'Green', 'value' => 'g']]];

    public function testAnIntegerHasItsRange(): void
    {
        $schema = $this->getSchema(Integer::class, ['first' => 1, 'last' => 5, 'step' => 1]);

        self::assertSame(['type' => 'integer', 'minimum' => 1, 'maximum' => 5], $schema);
        self::assertSame('array', $this->getSchema(Integer::class, ['first' => 1, 'last' => 5, 'multiple' => '1'])['type']);
    }

    public function testTheOptionsOfThePluginApplyWhereTheFieldHasNone(): void
    {
        $schema = $this->getSchema(Integer::class, [], ['first' => 10, 'last' => 20]);

        self::assertSame([10, 20], [$schema['minimum'], $schema['maximum']]);
    }

    public function testANumberHasItsLimits(): void
    {
        self::assertSame(['type' => 'number', 'minimum' => 0.0, 'maximum' => 100.0], $this->getSchema(Number::class, ['min' => 0, 'max' => 100]));
        self::assertSame(['type' => 'number'], $this->getSchema(Number::class));
    }

    public function testAFieldWithOptionsListsTheirValuesAndNamesTheirLabels(): void
    {
        $single = $this->getSchema(ListPlugin::class, self::OPTIONS + ['multiple' => '0']);
        $many   = $this->getSchema(ListPlugin::class, self::OPTIONS + ['multiple' => '1']);

        self::assertSame(['r', 'g'], $single['enum']);
        self::assertSame('Accepts: r (Red), g (Green).', $single['description']);
        self::assertSame(['type' => 'string', 'enum' => ['r', 'g']], $many['items']);
        self::assertSame(['r', 'g'], $this->getSchema(Radio::class, self::OPTIONS)['enum']);
    }

    public function testCheckboxesAlwaysStoreAList(): void
    {
        $schema = $this->getSchema(Checkboxes::class, self::OPTIONS);

        self::assertSame('array', $schema['type']);
        self::assertSame(['r', 'g'], $schema['items']['enum']);
    }

    public function testOtherTypesOfTheCoreAreDescribed(): void
    {
        self::assertSame(['type' => 'string'], $this->getSchema(Text::class));
        self::assertSame('uri', $this->getSchema(Url::class)['format']);
        self::assertSame('integer', $this->getSchema(User::class)['type']);
        self::assertSame('integer', $this->getSchema(UsergroupList::class)['type']);
        self::assertSame(['type' => 'integer'], $this->getSchema(UsergroupList::class, ['multiple' => '1'])['items']);
        self::assertSame(['imagefile', 'alt_text'], array_keys($this->getSchema(Media::class)['properties']));
        self::assertStringContainsString('YYYY-MM-DD HH:MM:SS', $this->getSchema(Calendar::class, ['showtime' => '1'])['description']);
        self::assertStringNotContainsString('HH:MM', $this->getSchema(Calendar::class, ['showtime' => '0'])['description']);
    }

    public function testANoteStoresNoValue(): void
    {
        self::assertSame(['type' => 'null'], $this->getSchema(Note::class));
    }

    public function testAValueThatCannotBeListedIsNotDescribed(): void
    {
        self::assertSame([], $this->getSchema(SQL::class));
        self::assertSame([], $this->getSchema(Subform::class));
    }

    /**
     * @param class-string<FieldsPlugin> $pluginClass
     * @param array<string, mixed>        $fieldParams  The options of the field
     * @param array<string, mixed>        $pluginParams The options of the plugin
     *
     * @return array<string, mixed>
     */
    private function getSchema(string $pluginClass, array $fieldParams = [], array $pluginParams = []): array
    {
        // The constructor of a field plugin asks for the application, which a unit test does not have
        /** @var FieldsPlugin $plugin */
        $plugin         = (new \ReflectionClass($pluginClass))->newInstanceWithoutConstructor();
        $plugin->params = new Registry($pluginParams);

        return $plugin->getResourceSchema((object) ['name' => 'a-field', 'fieldparams' => new Registry($fieldParams)]);
    }
}
