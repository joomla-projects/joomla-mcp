<?php

/**
 * @package     Joomla.UnitTest
 * @subpackage  WebService
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Tests\Unit\Libraries\Cms\WebService\Internal;

use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Input\WebserviceInput;
use PHPUnit\Framework\TestCase;

/**
 * @covers \Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Input\WebserviceInput
 */
final class InternalApiInputTest extends TestCase
{
    public function testItProvidesAnIsolatedJsonRequestView(): void
    {
        $input = new WebserviceInput(
            [
                'option' => 'com_content',
                'task'   => 'articles.edit',
                'id'     => 42,
                'data'   => ['title' => 'Changed'],
                'title'  => 'Changed',
            ],
            ['title' => 'Changed'],
            ['filter' => ['state' => 1]],
            'PATCH',
        );

        self::assertSame('PATCH', $input->getMethod());
        self::assertSame('{"title":"Changed"}', $input->getRaw());
        self::assertSame($input, $input->json);
        self::assertSame('Changed', $input->json->getString('title'));
        self::assertSame(42, $input->getInt('id'));
        self::assertSame(['state' => 1], $input->get->get('filter', [], 'array'));
    }

    public function testTheVariablesOfARouteReachTheBodyOfAPostRequest(): void
    {
        // The API application does the same, and the controller of the categories reads its extension from there.
        $input = new WebserviceInput(
            ['option' => 'com_categories', 'extension' => 'com_content', 'title' => 'New'],
            ['title' => 'New'],
            [],
            'POST',
            routeVariables: ['extension' => 'com_content'],
        );

        self::assertSame('com_content', $input->post->get('extension'));
        self::assertSame('New', $input->post->get('title'));
        // The body the controller decodes stays what the caller sent.
        self::assertSame('{"title":"New"}', $input->getRaw());
    }

    public function testOtherRequestsKeepTheirPostDataEmpty(): void
    {
        $input = new WebserviceInput(
            ['option' => 'com_categories', 'extension' => 'com_content', 'id' => 7],
            ['title' => 'Changed'],
            [],
            'PATCH',
            routeVariables: ['extension' => 'com_content', 'id' => 7],
        );

        self::assertNull($input->post->get('extension'));
        self::assertSame('com_content', $input->get('extension'));
    }
}
