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
use Joomla\CMS\WebService\Definition\CustomField\CustomFieldProviderInterface;
use Joomla\CMS\WebService\Definition\Resource\ResourceHydrator;
use Joomla\CMS\WebService\Definition\Resource\Schema\SchemaFactory;
use Joomla\CMS\WebService\Operation\OperationType;
use Joomla\Component\Categories\Api\Definition\Resource\Category;
use Joomla\Component\Content\Api\Definition\Resource\Article;
use PHPUnit\Framework\TestCase;

/**
 * Test how a resource takes and reports the values of the custom fields of a site.
 */
final class CustomFieldsTest extends TestCase
{
    public function testTheValuesAreDescribedAsAnObjectOfAnything(): void
    {
        foreach ([OperationType::CREATE, OperationType::UPDATE, OperationType::READ, OperationType::LIST] as $operationType) {
            $schema = (new SchemaFactory())->create(Article::class, $operationType);
            $fields = $schema['properties']['com_fields'];

            self::assertSame('object', $fields['type'], $operationType->name);
            self::assertTrue($fields['additionalProperties']);
            self::assertArrayNotHasKey('properties', $fields);
            self::assertArrayNotHasKey('default', $fields);
            self::assertStringContainsString('com_content.article', $fields['description']);
        }

        // A new record does not need them
        self::assertNotContains('com_fields', (new SchemaFactory())->create(Article::class, OperationType::CREATE)['required']);
    }

    public function testReportedValuesAreMovedIntoTheirPropertyAsTheyAre(): void
    {
        // The web services report the values next to the fields of the record, in the form the fields store them
        $row = ['id' => 7, 'title' => 'News', 'rating' => '4', 'sizes' => ['s', 'l'], 'unknown' => 'x'];

        $article = (new ResourceHydrator($this->createProvider()))->hydrate(Article::class, $row, OperationType::READ);

        self::assertSame(['rating' => '4', 'sizes' => ['s', 'l']], $article->toArray(OperationType::READ)['com_fields']);
    }

    public function testAFieldNamedLikeAFieldOfTheRecordIsNotTakenForACustomField(): void
    {
        $article = (new ResourceHydrator($this->createProvider()))->hydrate(Article::class, ['id' => 7, 'title' => 'News'], OperationType::READ);
        $data    = $article->toArray(OperationType::READ);

        self::assertSame('News', $data['title']);
        self::assertEquals(new \stdClass(), $data['com_fields']);
    }

    public function testWithoutAProviderNoValuesAreReported(): void
    {
        $article = (new ResourceHydrator())->hydrate(Article::class, ['id' => 7, 'title' => 'News', 'rating' => '4'], OperationType::READ);

        self::assertEquals(new \stdClass(), $article->toArray(OperationType::READ)['com_fields']);
    }

    public function testTheContextOfTheFieldsMayDependOnTheRecord(): void
    {
        $attribute = new CustomFields('{extension}.categories');

        self::assertSame('com_content.categories', $attribute->getContext(['id' => 7, 'extension' => 'com_content']));
        self::assertNull($attribute->getContext(['id' => 7]));
        self::assertSame('com_content.article', (new CustomFields('com_content.article'))->getContext());
    }

    public function testACategoryReportsTheFieldsOfItsExtension(): void
    {
        $hydrator = new ResourceHydrator($this->createProvider());
        $row      = ['id' => 7, 'title' => 'News', 'rating' => '4', 'region' => 'north'];

        $content = $hydrator->hydrate(Category::class, $row + ['extension' => 'com_content'], OperationType::READ);
        $contact = $hydrator->hydrate(Category::class, $row + ['extension' => 'com_contact'], OperationType::READ);
        $unknown = $hydrator->hydrate(Category::class, $row, OperationType::READ);

        self::assertSame(['rating' => '4'], $content->toArray(OperationType::READ)['com_fields']);
        self::assertSame(['region' => 'north'], $contact->toArray(OperationType::READ)['com_fields']);
        self::assertEquals(new \stdClass(), $unknown->toArray(OperationType::READ)['com_fields']);
    }

    private function createProvider(): CustomFieldProviderInterface
    {
        $names = [
            'com_content.article'    => ['rating', 'sizes', 'title'],
            'com_content.categories' => ['rating'],
            'com_contact.categories' => ['region'],
        ];

        $provider = $this->createStub(CustomFieldProviderInterface::class);
        $provider->method('getFieldNames')->willReturnCallback(static fn (string $context): array => $names[$context] ?? []);

        return $provider;
    }
}
