<?php

/**
 * Joomla! Content Management System
 *
 * @copyright  (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\CMS\MCP\Tool;

use Joomla\CMS\User\User;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Interface for all MCP tools
 *
 * @since  __DEPLOY_VERSION__
 */
interface ToolInterface
{
    /**
     * Get the tool name
     *
     * @return string
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getName(): string;

    /**
     * Get the tool schema (JSON Schema format)
     *
     * @return array
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getSchema(): array;

    /**
     * Execute the tool with the given parameters
     *
     * @param array $params  The tool parameters
     *
     * @return ToolResult  The tool result
     *
     * @since  __DEPLOY_VERSION__
     */
    public function execute(array $params): ToolResult;

    /**
     * Reports whether the user may see and use this tool.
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
