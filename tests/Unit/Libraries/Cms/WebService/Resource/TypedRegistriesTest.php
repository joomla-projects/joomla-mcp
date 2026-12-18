<?php

/**
 * @package     Joomla.UnitTest
 * @subpackage  WebService
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Tests\Unit\Libraries\Cms\WebService\Resource;

use Joomla\CMS\WebService\Definition\Resource\ResourceHydrator;
use Joomla\CMS\WebService\Definition\Resource\Schema\SchemaFactory;
use Joomla\CMS\WebService\Operation\OperationType;
use Joomla\Component\Categories\Api\Definition\Resource\Category;
use Joomla\Component\Contact\Api\Definition\Resource\Contact;
use Joomla\Component\Newsfeeds\Api\Definition\Resource\Newsfeed;
use Joomla\Component\Tags\Api\Definition\Resource\Tag;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Test the registries of the resources that have a fixed set of options: they name their properties.
 */
final class TypedRegistriesTest extends TestCase
{
    /**
     * @return array<string, array{class-string, OperationType, string, list<string>}>
     */
    public static function provideRegistries(): array
    {
        $feedImages = [
            'image_first', 'float_first', 'image_first_alt', 'image_first_alt_empty', 'image_first_caption',
            'image_second', 'float_second', 'image_second_alt', 'image_second_alt_empty', 'image_second_caption',
        ];
        $tagImages = [
            'image_intro', 'float_intro', 'image_intro_alt', 'image_intro_caption',
            'image_fulltext', 'float_fulltext', 'image_fulltext_alt', 'image_fulltext_caption',
        ];

        return [
            'contact metadata'   => [Contact::class, OperationType::UPDATE, 'metadata', ['robots', 'rights']],
            'news feed metadata' => [Newsfeed::class, OperationType::UPDATE, 'metadata', ['robots', 'rights']],
            'news feed images'   => [Newsfeed::class, OperationType::UPDATE, 'images', $feedImages],
            'category metadata'  => [Category::class, OperationType::UPDATE, 'metadata', ['author', 'robots']],
            'tag metadata'       => [Tag::class, OperationType::READ, 'metadata', ['author', 'robots']],
            'tag images'         => [Tag::class, OperationType::READ, 'images', $tagImages],
        ];
    }

    /**
     * @param class-string $className
     * @param list<string> $expected
     */
    #[DataProvider('provideRegistries')]
    public function testTheRegistryNamesItsProperties(string $className, OperationType $operationType, string $property, array $expected): void
    {
        $schema = (new SchemaFactory())->create($className, $operationType)['properties'][$property];

        self::assertSame('object', $schema['type']);
        self::assertSame($expected, array_keys($schema['properties']));
        self::assertNotEmpty($schema['description']);
    }

    public function testANewNewsFeedNeedsNeitherImagesNorMetadata(): void
    {
        // The web services store a news feed that names neither of them
        $schema = (new SchemaFactory())->create(Newsfeed::class, OperationType::CREATE);

        self::assertArrayHasKey('images', $schema['properties']);
        self::assertArrayHasKey('metadata', $schema['properties']);
        self::assertNotContains('images', $schema['required']);
        self::assertNotContains('metadata', $schema['required']);
        self::assertNotContains('params', $schema['required']);
    }

    public function testAnEmptyRegistryIsReportedWithItsDefaults(): void
    {
        // The web services report a registry without values as an empty list
        $contact = (new ResourceHydrator())->hydrate(Contact::class, ['id' => 3, 'name' => 'Jane', 'metadata' => []], OperationType::READ);

        self::assertEquals(['robots' => '', 'rights' => ''], (array) $contact->toArray(OperationType::READ)['metadata']);
    }
}
