<?php

/**
 * @package     Joomla.UnitTest
 * @subpackage  WebService
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Tests\Unit\Libraries\Cms\WebService\CustomField;

use Joomla\CMS\WebService\Definition\CustomField\CustomFieldDefinition;
use Joomla\CMS\WebService\Definition\CustomField\CustomFieldProviderInterface;
use Joomla\CMS\WebService\Definition\CustomField\CustomFieldValues;
use Joomla\CMS\WebService\Definition\Resource\ResourceHydrator;
use Joomla\CMS\WebService\Definition\Resource\ResourceNormaliser;
use Joomla\CMS\WebService\Definition\Resource\Schema\SchemaFactory;
use Joomla\CMS\WebService\Operation\OperationCompiler;
use Joomla\CMS\WebService\Operation\OperationType;
use Joomla\Component\Content\Api\Controller\ArticlesController;
use Joomla\Component\Content\Api\Definition\Resource\Article;
use Joomla\Tests\Unit\Libraries\Cms\WebService\Operation\ApiRoutes;
use PHPUnit\Framework\TestCase;

final class CustomFieldsTest extends TestCase
{
    public function testAResourceDescribesTheFieldsOfTheSiteWithTheirTypes(): void
    {
        $schema = (new SchemaFactory($this->createProvider()))->create(Article::class, OperationType::UPDATE);
        $fields = $schema['properties']['custom_fields'];

        self::assertSame(['type' => 'integer', 'minimum' => 1, 'maximum' => 5], $fields['properties']['rating']);
        self::assertSame(['r', 'g'], $fields['properties']['colour']['enum']);
        // A field that is created after a client read the description is accepted all the same.
        self::assertTrue($fields['additionalProperties']);
        // An update names the fields it changes, so none of them is required.
        self::assertArrayNotHasKey('required', $fields);
        self::assertArrayNotHasKey('required', $schema);
    }

    public function testANewRecordNeedsTheRequiredFields(): void
    {
        $schema = (new SchemaFactory($this->createProvider()))->create(Article::class, OperationType::CREATE);

        self::assertSame(['isbn'], $schema['properties']['custom_fields']['required']);
        self::assertContains('custom_fields', $schema['required']);
    }

    public function testAReportedFieldMayHaveNoValue(): void
    {
        $fields = (new SchemaFactory($this->createProvider()))->create(Article::class, OperationType::READ)['properties']['custom_fields'];

        self::assertSame(['integer', 'null'], $fields['properties']['rating']['type']);
        self::assertSame(['r', 'g', null], $fields['properties']['colour']['enum']);
        // A list without a value is an empty list.
        self::assertSame('array', $fields['properties']['sizes']['type']);
    }

    public function testWithoutAProviderTheValuesAreAnObjectOfAnything(): void
    {
        $fields = (new SchemaFactory())->create(Article::class, OperationType::READ)['properties']['custom_fields'];

        self::assertSame(['type', 'additionalProperties', 'description'], array_keys($fields));
    }

    public function testReportedValuesAreMovedIntoTheirPropertyAndConverted(): void
    {
        // The web services report the values next to the fields of the article, as they are stored.
        $row = [
            'id'     => 7,
            'title'  => 'An article',
            'rating' => '3',
            'colour' => ['g' => 'Green'],
            'sizes'  => ['s' => 'Small', 'l' => 'Large'],
            'isbn'   => '',
            'photo'  => '{"imagefile":"images/a.png","alt_text":"A"}',
        ];

        $article = (new ResourceHydrator($this->createProvider()))->hydrate(Article::class, $row, OperationType::READ);
        $data    = (new ResourceNormaliser())->normalise($article, OperationType::READ);

        self::assertSame(
            [
                'rating' => 3,
                'colour' => 'g',
                'sizes'  => ['s', 'l'],
                'isbn'   => '',
                'photo'  => ['imagefile' => 'images/a.png', 'alt_text' => 'A'],
            ],
            $data['custom_fields'],
        );
        self::assertArrayNotHasKey('rating', $data);
        self::assertSame('An article', $data['title']);
    }

    public function testARecordWithoutFieldsReportsAnEmptyObject(): void
    {
        $article = (new ResourceHydrator($this->createStub(CustomFieldProviderInterface::class)))
            ->hydrate(Article::class, ['id' => 7], OperationType::READ);

        self::assertEquals(new \stdClass(), (new ResourceNormaliser())->normalise($article, OperationType::READ)['custom_fields']);
    }

    public function testAFieldWithoutAValueReportsNone(): void
    {
        $values = new CustomFieldValues();

        self::assertNull($values->fromWebService('', ['type' => 'integer']));
        self::assertNull($values->fromWebService([], ['type' => 'string', 'enum' => ['a']]));
        self::assertSame([], $values->fromWebService('', ['type' => 'array', 'items' => ['type' => 'integer']]));
        self::assertSame([2, 6], $values->fromWebService(['2', '6'], ['type' => 'array', 'items' => ['type' => 'integer']]));
        self::assertSame(12.5, $values->fromWebService('12.5', ['type' => 'number']));
        // The keys of options that look like numbers come back as text, as the schema lists them.
        self::assertSame('1', $values->fromWebService([1 => 'Yes'], ['type' => 'string', 'enum' => ['1', '0']]));
        // A value without a described type is passed on as it is.
        self::assertSame(['row0' => ['a' => 'b']], $values->fromWebService(['row0' => ['a' => 'b']], []));
    }

    public function testAnOperationSaysUnderWhichKeyTheWebServiceTakesTheValues(): void
    {
        $operations = (new OperationCompiler())->compile(
            ArticlesController::class,
            ApiRoutes::createCrudRoutes('v1/content/articles', 'articles', ['component' => 'com_content']),
        );

        self::assertSame([], $operations[0]->requestBodyNames);
        self::assertSame(['custom_fields' => 'com_fields'], $operations[2]->requestBodyNames);
        self::assertSame(['custom_fields' => 'com_fields'], $operations[3]->requestBodyNames);
    }

    private function createProvider(): CustomFieldProviderInterface
    {
        $provider = $this->createStub(CustomFieldProviderInterface::class);
        $provider->method('getFields')->willReturnCallback(static fn (string $context): array => $context !== 'com_content.article' ? [] : [
            'rating' => new CustomFieldDefinition('rating', ['type' => 'integer', 'minimum' => 1, 'maximum' => 5]),
            'colour' => new CustomFieldDefinition('colour', ['type' => 'string', 'enum' => ['r', 'g']]),
            'sizes'  => new CustomFieldDefinition('sizes', ['type' => 'array', 'items' => ['type' => 'string', 'enum' => ['s', 'l']]]),
            'isbn'   => new CustomFieldDefinition('isbn', ['type' => 'string'], true),
            'photo'  => new CustomFieldDefinition('photo', ['type' => 'object']),
        ]);

        return $provider;
    }
}
