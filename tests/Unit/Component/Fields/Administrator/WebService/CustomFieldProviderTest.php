<?php

/**
 * @package     Joomla.UnitTest
 * @subpackage  com_fields
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Tests\Unit\Component\Fields\Administrator\WebService;

use Joomla\Component\Fields\Administrator\WebService\CustomFieldProvider;
use Joomla\Registry\Registry;
use PHPUnit\Framework\TestCase;

final class CustomFieldProviderTest extends TestCase
{
    public function testAnIntegerFieldHasItsRange(): void
    {
        $definition = (new CustomFieldProvider())->createDefinition($this->createField('integer', ['first' => 1, 'last' => 5, 'step' => 1]));

        self::assertSame('rating', $definition->name);
        self::assertSame('integer', $definition->schema['type']);
        self::assertSame([1, 5], [$definition->schema['minimum'], $definition->schema['maximum']]);
        self::assertSame('Rating. How good it is', $definition->schema['description']);
    }

    public function testAFieldWithOptionsListsTheirValuesAndNamesTheirLabels(): void
    {
        $options = ['options' => ['options0' => ['name' => 'Red', 'value' => 'r'], 'options1' => ['name' => 'Green', 'value' => 'g']]];
        $single  = (new CustomFieldProvider())->createDefinition($this->createField('list', $options + ['multiple' => '0']));
        $many    = (new CustomFieldProvider())->createDefinition($this->createField('list', $options + ['multiple' => '1']));
        $boxes   = (new CustomFieldProvider())->createDefinition($this->createField('checkboxes', $options));

        self::assertSame(['r', 'g'], $single->schema['enum']);
        self::assertStringContainsString('Accepts: r (Red), g (Green).', $single->schema['description']);
        self::assertSame(['type' => 'string', 'enum' => ['r', 'g']], $many->schema['items']);
        self::assertSame('array', $boxes->schema['type']);
    }

    public function testOtherTypesOfTheCoreAreDescribed(): void
    {
        $provider = new CustomFieldProvider();

        self::assertSame('number', $provider->createDefinition($this->createField('number', ['min' => 0, 'max' => 100]))->schema['type']);
        self::assertSame(100.0, $provider->createDefinition($this->createField('number', ['min' => 0, 'max' => 100]))->schema['maximum']);
        self::assertSame('uri', $provider->createDefinition($this->createField('url'))->schema['format']);
        self::assertSame('integer', $provider->createDefinition($this->createField('user'))->schema['type']);
        self::assertSame('array', $provider->createDefinition($this->createField('usergrouplist', ['multiple' => '1']))->schema['type']);
        self::assertSame(['imagefile', 'alt_text'], array_keys($provider->createDefinition($this->createField('media'))->schema['properties']));
        self::assertStringContainsString('YYYY-MM-DD HH:MM:SS', $provider->createDefinition($this->createField('calendar', ['showtime' => '1']))->schema['description']);
    }

    public function testAnUnknownTypeIsPassedOnWithoutAType(): void
    {
        $definition = (new CustomFieldProvider())->createDefinition($this->createField('subform'));

        self::assertArrayNotHasKey('type', $definition->schema);
        self::assertStringContainsString('A field of the type subform.', $definition->schema['description']);
    }

    public function testANoteHoldsNoValue(): void
    {
        self::assertNull((new CustomFieldProvider())->createDefinition($this->createField('note')));
    }

    public function testARequiredFieldIsRequired(): void
    {
        $field           = $this->createField('text');
        $field->required = 1;

        self::assertTrue((new CustomFieldProvider())->createDefinition($field)->required);
        self::assertFalse((new CustomFieldProvider())->createDefinition($this->createField('text'))->required);
    }

    /**
     * @param array<string, mixed> $params
     */
    private function createField(string $type, array $params = []): \stdClass
    {
        return (object) [
            'name'        => 'rating',
            'type'        => $type,
            'label'       => 'Rating',
            'description' => '<p>How good it is</p>',
            'required'    => 0,
            'fieldparams' => new Registry($params),
        ];
    }
}
