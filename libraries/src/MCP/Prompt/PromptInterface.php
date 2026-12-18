<?php

/**
 * Joomla! Content Management System
 *
 * @copyright  (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\CMS\MCP\Prompt;

use Joomla\CMS\User\User;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Interface for all MCP prompts
 *
 * @since  __DEPLOY_VERSION__
 */
interface PromptInterface
{
    /**
     * Get the prompt name
     *
     * @return  string
     *
     * @since   __DEPLOY_VERSION__
     */
    public function getName(): string;

    /**
     * Get the prompt description
     *
     * @return  string
     *
     * @since   __DEPLOY_VERSION__
     */
    public function getDescription(): string;

    /**
     * Get the prompt title
     *
     * @return  string
     *
     * @since   __DEPLOY_VERSION__
     */
    public function getTitle(): string;

    /**
     * Get the arguments the prompt accepts
     *
     * Each entry is an array with a `name`, and optionally a `title`, a `description` and a boolean `required`.
     *
     * @return  array<int, array{name: string, title?: string, description?: string, required?: bool}>
     *
     * @since   __DEPLOY_VERSION__
     */
    public function getArguments(): array;

    /**
     * Resolve the prompt into the messages for the given arguments
     *
     * @param   array<string, string>  $arguments  The argument values supplied by the client, keyed by name
     *
     * @return  PromptResult
     *
     * @since   __DEPLOY_VERSION__
     */
    public function get(array $arguments): PromptResult;

    /**
     * Reports whether the user may see and use this prompt.
     *
     * The MCP server neither lists nor runs it for a user this method turns away, and reports it as unknown.
     * Return true only on purpose: a valid token is the only other requirement.
     *
     * @param   User  $user  The user the token belongs to
     *
     * @return  boolean
     *
     * @since   __DEPLOY_VERSION__
     */
    public function isAuthorised(User $user): bool;
}
