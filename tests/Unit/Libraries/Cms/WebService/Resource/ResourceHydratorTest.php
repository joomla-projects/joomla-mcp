<?php

namespace Joomla\Tests\Unit\Libraries\Cms\WebService\Resource;

use Joomla\CMS\WebService\Operation\OperationType;
use Joomla\Component\Content\Api\Definition\Resource\Article;
use PHPUnit\Framework\TestCase;

final class ResourceHydratorTest extends TestCase
{
    public function testCreateHydrationRetainsDefaults(): void
    {
        /** @var Article $article */
        $article = Article::fromArray(
            ['title' => 'Example', 'catid' => 2],
            OperationType::CREATE,
        );

        self::assertSame('', $article->alias);
        self::assertSame('*', $article->language);
    }

    public function testUpdateHydrationPreservesPresenceSemantics(): void
    {
        /** @var Article $article */
        $article = Article::fromArray(
            ['title' => 'Changed', 'note' => null],
            OperationType::UPDATE,
        );

        self::assertTrue($article->has('title'));
        self::assertTrue($article->has('note'));
        self::assertNull($article->note);
        self::assertFalse($article->has('alias'));
    }

    public function testWritingAGuardedPropertyIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Property id is guarded');

        Article::fromArray(['id' => 4], OperationType::UPDATE);
    }

    public function testGuardedPropertiesAreReadable(): void
    {
        /** @var Article $article */
        $article = Article::fromArray(['id' => 4, 'hits' => 10], OperationType::READ);

        self::assertSame(4, $article->id);
        self::assertSame(10, $article->hits);
    }

    public function testHiddenPropertiesAreSkipped(): void
    {
        // The list query does not return urls, so the LIST projection hides it.
        /** @var Article $article */
        $article = Article::fromArray(['title' => 'Listed', 'urls' => ['urla' => 'https://example.org']], OperationType::LIST);

        self::assertSame('Listed', $article->title);
        self::assertFalse(isset($article->urls));
    }

    public function testNestedValueObjectsAreHydratedWithTheirDefaults(): void
    {
        /** @var Article $article */
        $article = Article::fromArray(['images' => [], 'metadata' => ['robots' => 'noindex']], OperationType::READ);

        self::assertSame('', $article->images->image_intro);
        self::assertSame('noindex', $article->metadata->robots);
        self::assertSame('', $article->metadata->author);
        self::assertSame('', $article->toArray(OperationType::READ)['images']['image_intro']);
    }

    public function testDatesAreReadAsUtcAndZeroDatesBecomeNull(): void
    {
        /** @var Article $article */
        $article = Article::fromArray(
            ['created' => '2025-05-30 12:00:00', 'publish_up' => '2025-05-30 12:00:00', 'publish_down' => '0000-00-00 00:00:00'],
            OperationType::READ,
        );

        self::assertInstanceOf(\DateTimeImmutable::class, $article->created);
        self::assertSame('2025-05-30T12:00:00+00:00', $article->toArray(OperationType::READ)['created']);
        self::assertNull($article->publish_down);
    }

    public function testAnObjectPropertyAcceptsAnAssociativeArray(): void
    {
        /** @var Article $article */
        $article = Article::fromArray(['category' => ['type' => 'categories', 'id' => '2']], OperationType::READ);

        self::assertSame('categories', $article->category->type);
    }

    public function testNumericIdentifiersAreConvertedWhenReading(): void
    {
        /** @var Article $article */
        $article = Article::fromArray(['id' => '49'], OperationType::READ);

        self::assertSame(49, $article->id);
    }

    public function testAnInvalidValueIsSkippedInsteadOfFailingTheResource(): void
    {
        /** @var Article $article */
        $article = Article::fromArray(['title' => 'Kept', 'state' => 99], OperationType::READ);

        self::assertSame('Kept', $article->title);
        self::assertFalse(isset($article->state));
    }

    public function testAdditionalPropertiesArePreserved(): void
    {
        /** @var Article $article */
        $article = Article::fromArray(
            ['custom_colour' => 'blue'],
            OperationType::UPDATE,
        );

        self::assertSame('blue', $article->getAdditionalProperties()['custom_colour']);
        self::assertSame('blue', $article->toArray(OperationType::UPDATE)['custom_colour']);
    }
}
