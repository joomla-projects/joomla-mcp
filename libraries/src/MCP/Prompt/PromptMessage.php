<?php

/**
 * Joomla! Content Management System
 *
 * @copyright  (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\CMS\MCP\Prompt;

use Joomla\CMS\MCP\Content\ContentInterface;
use Joomla\CMS\MCP\Content\TextContent;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * One message of a prompt: who says it, and what.
 *
 * @since  __DEPLOY_VERSION__
 */
final readonly class PromptMessage
{
    /**
     * @param PromptRole       $role     The speaker of the message
     * @param ContentInterface $content  The content of the message
     *
     * @since  __DEPLOY_VERSION__
     */
    public function __construct(public PromptRole $role, public ContentInterface $content)
    {
    }

    /**
     * Create a message spoken by the user
     *
     * @param ContentInterface|string $content  The content; a string becomes text content
     *
     * @return self
     *
     * @since  __DEPLOY_VERSION__
     */
    public static function user(ContentInterface|string $content): self
    {
        return new self(PromptRole::User, \is_string($content) ? new TextContent($content) : $content);
    }

    /**
     * Create a message spoken by the assistant
     *
     * @param ContentInterface|string $content  The content; a string becomes text content
     *
     * @return self
     *
     * @since  __DEPLOY_VERSION__
     */
    public static function assistant(ContentInterface|string $content): self
    {
        return new self(PromptRole::Assistant, \is_string($content) ? new TextContent($content) : $content);
    }

    /**
     * Get the wire format representation of the message
     *
     * @return array
     *
     * @since  __DEPLOY_VERSION__
     */
    public function toArray(): array
    {
        return ['role' => $this->role->value, 'content' => $this->content->toArray()];
    }
}
