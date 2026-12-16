<?php

/**
 * @package         Joomla.MCP
 * @subpackage      com_mcp
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license         GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Joomla\Component\MCP\Api\Auth;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\Registry\Registry;

/**
 * The MCP client a request was authenticated as: the record of the backend, reduced to what serving the request
 * needs. The token itself is not part of it.
 *
 * @since  __DEPLOY_VERSION__
 */
final readonly class ClientConnection
{
    /**
     * @param   integer   $id      The id of the client record.
     * @param   string    $name    The name the administrator gave the client.
     * @param   integer   $userId  The user the client acts as.
     * @param   Registry  $params  The client's own settings, such as the abilities it may use.
     *
     * @since   __DEPLOY_VERSION__
     */
    public function __construct(
        public int $id,
        public string $name,
        public int $userId,
        public Registry $params,
    ) {
    }

    /**
     * Create a client connection from its stored record
     *
     * @param   array  $record  The row of the client table
     *
     * @return  self
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function fromRecord(array $record): self
    {
        return new self(
            (int) ($record['id'] ?? 0),
            (string) ($record['client_name'] ?? ''),
            (int) ($record['user_id'] ?? 0),
            new Registry($record['params'] ?? []),
        );
    }
}
