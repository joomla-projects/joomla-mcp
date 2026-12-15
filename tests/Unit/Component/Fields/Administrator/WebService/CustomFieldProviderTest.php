<?php

/**
 * @package     Joomla.UnitTest
 * @subpackage  com_fields
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Tests\Unit\Component\Fields\Administrator\WebService;

use Joomla\CMS\Event\CustomFields\GetResourceSchemaEvent;
use Joomla\Component\Fields\Administrator\WebService\CustomFieldProvider;
use Joomla\Event\Dispatcher;
use PHPUnit\Framework\TestCase;

final class CustomFieldProviderTest extends TestCase
{
    public function testTheSchemaComesFromThePluginAndTheMeaningFromTheField(): void
    {
        $definition = $this->createProvider(['type' => 'integer', 'minimum' => 1, 'description' => 'A hint.'])
            ->createDefinition($this->createField('integer'));

        self::assertSame('rating', $definition->name);
        self::assertSame('integer', $definition->schema['type']);
        self::assertSame(1, $definition->schema['minimum']);
        self::assertSame('Rating. How good it is A hint.', $definition->schema['description']);
    }

    public function testAFieldNoPluginDescribesIsPassedOnWithoutAType(): void
    {
        $definition = $this->createProvider(null)->createDefinition($this->createField('subform'));

        self::assertArrayNotHasKey('type', $definition->schema);
        self::assertStringContainsString('A field of the type subform.', $definition->schema['description']);
    }

    public function testAFieldThatStoresNoValueIsLeftOut(): void
    {
        self::assertNull($this->createProvider(['type' => 'null'])->createDefinition($this->createField('note')));
    }

    public function testARequiredFieldIsRequired(): void
    {
        $field           = $this->createField('text');
        $field->required = 1;
        $provider        = $this->createProvider(['type' => 'string']);

        self::assertTrue($provider->createDefinition($field)->required);
        self::assertFalse($provider->createDefinition($this->createField('text'))->required);
    }

    /**
     * @param array<string, mixed>|null $schema What the plugin of the field answers, null for no answer
     */
    private function createProvider(?array $schema): CustomFieldProvider
    {
        $dispatcher = new Dispatcher();
        $dispatcher->addListener('onCustomFieldsGetResourceSchema', static function (GetResourceSchemaEvent $event) use ($schema): void {
            if ($schema !== null) {
                $event->addResult($schema);
            }
        });

        return new CustomFieldProvider($dispatcher);
    }

    private function createField(string $type): \stdClass
    {
        return (object) [
            'name'        => 'rating',
            'type'        => $type,
            'label'       => 'Rating',
            'description' => '<p>How good it is</p>',
            'required'    => 0,
        ];
    }
}
