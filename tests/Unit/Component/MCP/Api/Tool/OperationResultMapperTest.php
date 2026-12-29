<?php

/**
 * @package     Joomla.UnitTest
 * @subpackage  com_mcp
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Tests\Unit\Components\ComMcp\Api\Tool;

use Joomla\CMS\WebService\Operation\OperationCompiler;
use Joomla\CMS\WebService\Operation\OperationDefinition;
use Joomla\Component\Content\Api\Controller\ArticlesController;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\OperationResult;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\OperationResultMapper;
use Joomla\Tests\Unit\Libraries\Cms\WebService\Operation\ApiRoutes;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\OperationResultMapper
 */
final class OperationResultMapperTest extends TestCase
{
    private function createOperation(string $suffix): OperationDefinition
    {
        foreach ((new OperationCompiler())->compile(ArticlesController::class, ApiRoutes::createCrudRoutes('v1/content/articles', 'articles', ['component' => 'com_content'])) as $operation) {
            if (str_ends_with($operation->operationId, '.' . $suffix)) {
                return $operation;
            }
        }

        self::fail('Unknown operation ' . $suffix);
    }

    /**
     * @param array<string, mixed> $attributes
     * @param array<string, mixed> $relationships
     *
     * @return array<string, mixed>
     */
    private function resource(string $id, array $attributes = [], array $relationships = []): array
    {
        return [
            'type'          => 'articles',
            'id'            => $id,
            'attributes'    => ['title' => 'Example'] + $attributes,
            'relationships' => $relationships,
        ];
    }

    public function testItFlattensAResourceAndConvertsItsIdentifier(): void
    {
        $result = (new OperationResultMapper())->map(
            $this->createOperation('get'),
            new OperationResult(200, ['data' => $this->resource('42')]),
        );

        self::assertSame(42, $result->body['id']);
        self::assertSame('Example', $result->body['title']);
        self::assertNull($result->meta);
    }

    public function testItPassesAnErrorBodyThroughUntouched(): void
    {
        // A conflict response also has a data block, but it carries a message rather than a JSON:API resource.
        $conflict = [
            'success' => true,
            'data'    => [
                'status'  => 'Conflict',
                'code'    => 409,
                'message' => 'Resource not in state that can be deleted, must be trashed before it can be deleted',
            ],
        ];

        $result = (new OperationResultMapper())->map($this->createOperation('delete'), new OperationResult(409, $conflict));

        self::assertFalse($result->isSuccessful());
        self::assertSame($conflict, $result->body);
    }

    public function testItConvertsStoredDatesToRfc3339(): void
    {
        // Joomla returns dates as Y-m-d H:i:s and a zero date for an unset one.
        $result = (new OperationResultMapper())->map($this->createOperation('get'), new OperationResult(200, [
            'data' => $this->resource('3', [
                'created'      => '2025-05-30 12:00:00',
                'publish_up'   => null,
                'publish_down' => '0000-00-00 00:00:00',
            ]),
        ]));

        self::assertSame('2025-05-30T12:00:00+00:00', $result->body['created']);
        self::assertNull($result->body['publish_up']);
        self::assertNull($result->body['publish_down']);
    }

    public function testARecordBelongsToTheContextTheOperationWasCalledWith(): void
    {
        $result = (new OperationResultMapper())->map(
            $this->createOperation('get'),
            new OperationResult(200, ['data' => $this->resource('1', ['title' => 'News'])]),
            ['language' => 'en-GB'],
        );

        // What the web service reports itself is kept
        $reported = (new OperationResultMapper())->map(
            $this->createOperation('get'),
            new OperationResult(200, ['data' => $this->resource('1', ['language' => 'de-DE'])]),
            ['language' => 'en-GB'],
        );

        self::assertSame('en-GB', $result->body['language']);
        self::assertSame('de-DE', $reported->body['language']);
    }

    public function testItConvertsDatesInEveryRowOfACollection(): void
    {
        $result = (new OperationResultMapper())->map($this->createOperation('list'), new OperationResult(200, [
            'data' => [
                $this->resource('1', ['created' => '2025-01-07 08:15:00']),
                $this->resource('2', ['created' => '2025-02-03 10:05:00']),
            ],
        ]));

        self::assertSame('2025-01-07T08:15:00+00:00', $result->body[0]['created']);
        self::assertSame('2025-02-03T10:05:00+00:00', $result->body[1]['created']);
    }

    public function testItReportsUnsetObjectsWithTheirDefaultsAndTheCategoryRelationship(): void
    {
        // Joomla returns an unset object such as the images of an article as an empty list, and the category as a
        // relationship rather than an attribute.
        $result = (new OperationResultMapper())->map($this->createOperation('get'), new OperationResult(200, [
            'data' => $this->resource(
                '3',
                ['images' => [], 'metadata' => [], 'urls' => [], 'tags' => []],
                ['category' => ['data' => ['type' => 'categories', 'id' => '2']], 'tags' => ['data' => []]],
            ),
        ]));

        self::assertSame('', $result->body['images']['image_intro']);
        self::assertSame('', $result->body['metadata']['robots']);
        self::assertSame('', $result->body['urls']['urla']);
        self::assertSame([], $result->body['tags']);
        self::assertSame('categories', $result->body['category']->type);
    }

    public function testItLeavesAListRowWithoutThePropertiesTheListHides(): void
    {
        $result = (new OperationResultMapper())->map($this->createOperation('list'), new OperationResult(200, [
            'data' => [$this->resource('1', ['urls' => []])],
        ]));

        self::assertArrayNotHasKey('urls', $result->body[0]);
    }

    public function testOnlyASingleArticleReportsItsTexts(): void
    {
        $texts   = ['introtext' => 'Intro', 'fulltext' => 'Full', 'text' => 'Intro Full'];
        $article = $this->resource('1', $texts);
        $mapper  = new OperationResultMapper();

        $row    = $mapper->map($this->createOperation('list'), new OperationResult(200, ['data' => [$article]]))->body[0];
        $single = $mapper->map($this->createOperation('get'), new OperationResult(200, ['data' => $article]))->body;

        self::assertSame('Example', $row['title']);
        self::assertSame([], array_intersect_key($row, $texts));
        self::assertSame($texts, array_intersect_key($single, $texts));

        self::assertSame([], array_intersect_key($this->createOperation('list')->outputSchema['items']['properties'], $texts));
        self::assertCount(3, array_intersect_key($this->createOperation('get')->outputSchema['properties'], $texts));
    }

    public function testItKeepsThePagingMetaOfAList(): void
    {
        $result = (new OperationResultMapper())->map($this->createOperation('list'), new OperationResult(200, [
            'data' => [],
            'meta' => ['total-pages' => 6],
        ]));

        self::assertSame([], $result->body);
        self::assertSame(['total-pages' => 6], $result->meta);
    }

    public function testAnOperationWithoutBodyIsLeftAlone(): void
    {
        $result = new OperationResult(204, null);

        self::assertSame($result, (new OperationResultMapper())->map($this->createOperation('delete'), $result));
    }
}
