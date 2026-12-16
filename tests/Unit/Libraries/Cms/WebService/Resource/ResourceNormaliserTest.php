<?php

namespace Joomla\Tests\Unit\Libraries\Cms\WebService\Resource;

use Joomla\CMS\WebService\Operation\OperationType;
use Joomla\Component\Content\Api\Definition\Resource\Article;
use Joomla\Component\Fields\Api\Definition\Resource\FieldGroup;
use PHPUnit\Framework\TestCase;

final class ResourceNormaliserTest extends TestCase
{
    public function testNestedValueObjectsAreNormalisedToArrays(): void
    {
        $data = Article::fromArray(['images' => ['image_intro' => 'a.png']], OperationType::READ)
            ->toArray(OperationType::READ);

        self::assertIsArray($data['images']);
        self::assertSame('a.png', $data['images']['image_intro']);
        self::assertSame('', $data['images']['image_fulltext']);
    }

    public function testHiddenPropertiesAreOmittedPerOperation(): void
    {
        $article = Article::fromArray(['title' => 'Example', 'urls' => []], OperationType::READ);

        self::assertArrayHasKey('urls', $article->toArray(OperationType::READ));
        self::assertArrayNotHasKey('urls', $article->toArray(OperationType::LIST));
    }

    public function testEnumsAndDatesAreScalars(): void
    {
        $data = Article::fromArray(['state' => 1, 'created' => '2025-05-30 12:00:00'], OperationType::READ)
            ->toArray(OperationType::READ);

        self::assertSame(1, $data['state']);
        self::assertSame('2025-05-30T12:00:00+00:00', $data['created']);
    }

    public function testAPropertyGuardedForOneOperationIsWrittenInTheOthers(): void
    {
        $group = FieldGroup::fromArray(['context' => 'com_content.article', 'title' => 'Details'], OperationType::CREATE);

        self::assertSame('com_content.article', $group->toArray(OperationType::CREATE)['context']);
        self::assertArrayNotHasKey('context', $group->toArray(OperationType::UPDATE));
    }
}
