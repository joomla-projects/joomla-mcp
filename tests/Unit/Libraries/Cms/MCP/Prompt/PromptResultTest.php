<?php

/**
 * @package     Joomla.UnitTest
 * @subpackage  Mcp
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Tests\Unit\Libraries\Cms\MCP\Prompt;

use Joomla\CMS\MCP\Content\ImageContent;
use Joomla\CMS\MCP\Prompt\PromptMessage;
use Joomla\CMS\MCP\Prompt\PromptResult;
use Joomla\CMS\MCP\Prompt\PromptRole;
use Joomla\Tests\Unit\UnitTestCase;

/**
 * Test class for PromptResult and PromptMessage.
 *
 * @package     Joomla.UnitTest
 * @subpackage  Mcp
 * @since       __DEPLOY_VERSION__
 */
class PromptResultTest extends UnitTestCase
{
    /**
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function testTextCreatesASingleUserMessage(): void
    {
        $result = PromptResult::text('Summarise this');

        $this->assertNull($result->getDescription());
        $this->assertSame(
            [['role' => 'user', 'content' => ['type' => 'text', 'text' => 'Summarise this']]],
            array_map(static fn (PromptMessage $message) => $message->toArray(), $result->getMessages())
        );
    }

    /**
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function testMessagesKeepTheirOrderAndRole(): void
    {
        $result = PromptResult::fromMessages(PromptMessage::user('Question'), PromptMessage::assistant('Answer'));

        $this->assertSame(
            [PromptRole::User, PromptRole::Assistant],
            array_map(static fn (PromptMessage $message) => $message->role, $result->getMessages())
        );
    }

    /**
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function testAMessageAcceptsContentOtherThanText(): void
    {
        $image = new ImageContent('aW1hZ2U=', 'image/png');

        $this->assertSame($image, PromptMessage::user($image)->content);
    }

    /**
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function testWithDescriptionLeavesTheOriginalUntouched(): void
    {
        $result    = PromptResult::text('Summarise this');
        $described = $result->withDescription('A summary request');

        $this->assertNull($result->getDescription());
        $this->assertSame('A summary request', $described->getDescription());
        $this->assertSame($result->getMessages(), $described->getMessages());
    }
}
