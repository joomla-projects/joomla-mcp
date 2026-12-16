<?php

/**
 * @package     Joomla.UnitTest
 * @subpackage  WebService
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Tests\Unit\Libraries\Cms\WebService\CustomField;

use Joomla\CMS\WebService\Definition\Attribute\Property\CustomFields;
use Joomla\CMS\WebService\Definition\CustomField\CustomFieldDefinition;
use Joomla\CMS\WebService\Definition\CustomField\CustomFieldProviderInterface;
use Joomla\CMS\WebService\Definition\Resource\ResourceHydrator;
use Joomla\CMS\WebService\Definition\Resource\Schema\SchemaFactory;
use Joomla\CMS\WebService\Operation\OperationType;
use Joomla\Component\Categories\Api\Definition\Resource\Category;
use PHPUnit\Framework\TestCase;

/**
 * Test custom fields whose context depends on the record, as those of a category do on its extension.
 */
final class RecordCustomFieldsTest extends TestCase
{
    public function testTheContextOfTheFieldsTakesThePropertyOfTheRecord(): void
    {
        $attribute = new CustomFields('{extension}.categories');

        self::assertSame('com_content.categories', $attribute->getContext(['id' => 7, 'extension' => 'com_content']));
        self::assertNull($attribute->getContext());
        self::assertNull($attribute->getContext(['id' => 7]));
        self::assertSame('com_content.article', (new CustomFields('com_content.article'))->getContext());
    }

    public function testTheSchemaDoesNotNameFieldsThatDependOnTheRecord(): void
    {
        $fields = (new SchemaFactory($this->createProvider()))->create(Category::class, OperationType::UPDATE)['properties']['com_fields'];

        self::assertSame('object', $fields['type']);
        self::assertArrayNotHasKey('properties', $fields);
    }

    public function testACategoryReportsTheFieldsOfItsExtension(): void
    {
        $hydrator = new ResourceHydrator($this->createProvider());
        $row      = ['id' => 7, 'title' => 'News', 'rating' => '4', 'region' => 'north'];

        $content = $hydrator->hydrate(Category::class, $row + ['extension' => 'com_content'], OperationType::READ);
        $contact = $hydrator->hydrate(Category::class, $row + ['extension' => 'com_contact'], OperationType::READ);

        self::assertSame(['rating' => 4], $content->toArray(OperationType::READ)['com_fields']);
        self::assertSame(['region' => 'north'], $contact->toArray(OperationType::READ)['com_fields']);

        // Without the extension the fields are not known
        $unknown = $hydrator->hydrate(Category::class, $row, OperationType::READ)->toArray(OperationType::READ);

        self::assertEquals(new \stdClass(), $unknown['com_fields']);
    }

    private function createProvider(): CustomFieldProviderInterface
    {
        $fields = [
            'com_content.categories' => ['rating' => new CustomFieldDefinition('rating', ['type' => 'integer'])],
            'com_contact.categories' => ['region' => new CustomFieldDefinition('region', ['type' => 'string'])],
        ];

        $provider = $this->createStub(CustomFieldProviderInterface::class);
        $provider->method('getFields')->willReturnCallback(static fn (string $context): array => $fields[$context] ?? []);

        return $provider;
    }
}
