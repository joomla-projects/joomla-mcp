<?php

/**
 * Joomla! Content Management System
 *
 * @copyright  (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\CMS\MCP\Prompt;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Result of resolving a prompt: the messages a client hands to its model.
 *
 * Value object shielding prompt implementations from the underlying MCP SDK types;
 * the endpoint converts it to the wire format.
 *
 * @since  __DEPLOY_VERSION__
 */
final readonly class PromptResult
{
    /**
     * Constructor.
     *
     * @param PromptMessage[] $messages     The messages of the prompt
     * @param string|null     $description  A description of the resolved prompt
     *
     * @since  __DEPLOY_VERSION__
     */
    private function __construct(private array $messages, private ?string $description = null)
    {
    }

    /**
     * Create a result from one or more messages
     *
     * @param PromptMessage ...$messages  The messages
     *
     * @return self
     *
     * @since  __DEPLOY_VERSION__
     */
    public static function fromMessages(PromptMessage ...$messages): self
    {
        return new self(array_values($messages));
    }

    /**
     * Create a result with a single text message spoken by the user
     *
     * @param string $text  The text of the message
     *
     * @return self
     *
     * @since  __DEPLOY_VERSION__
     */
    public static function text(string $text): self
    {
        return new self([PromptMessage::user($text)]);
    }

    /**
     * Return a copy that carries a description of the resolved prompt
     *
     * @param string $description  The description
     *
     * @return self
     *
     * @since  __DEPLOY_VERSION__
     */
    public function withDescription(string $description): self
    {
        return new self($this->messages, $description);
    }

    /**
     * Get the messages
     *
     * @return PromptMessage[]
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getMessages(): array
    {
        return $this->messages;
    }

    /**
     * Get the description
     *
     * @return string|null
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getDescription(): ?string
    {
        return $this->description;
    }
}
