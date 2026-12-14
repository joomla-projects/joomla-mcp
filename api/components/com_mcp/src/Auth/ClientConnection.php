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
 * An MCP client as stored in the backend: its token, the user it acts as and its own settings, such as the tools it
 * may use.
 *
 * @since  __DEPLOY_VERSION__
 */
class ClientConnection
{
    public int $pid;
    public \DateTime $tstamp;
    public \DateTime $crdate;
    public string $token;
    public int $userid;
    public string $client_name;
    public \DateTime $expires;
    public \DateTime $last_used;
    public string $created_ip;
    public string $last_used_ip;

    /**
     * @param   Registry  $params  Client parameters.
     *
     * @since   __DEPLOY_VERSION__
     */
    public function __construct(public Registry $params = new Registry())
    {
    }

    /**
     * Create a client connection from its stored record
     *
     * @param array $data
     * @return ClientConnection
     * @throws \DateMalformedStringException
     */
    public static function fromArray(array $data): self
    {
        $clientConnection               = new self(new Registry($data['params'] ?? []));
        $clientConnection->pid          = $data['pid'] ?? 0;
        $clientConnection->tstamp       = new \DateTime($data['tstamp'] ?? 'now');
        $clientConnection->crdate       = new \DateTime($data['crdate'] ?? 'now');
        $clientConnection->token        = $data['client_token'] ?? '';
        $clientConnection->userid       = $data['user_id'] ?? 0;
        $clientConnection->client_name  = $data['client_name'] ?? '';
        $clientConnection->expires      = new \DateTime($data['expires'] ?? '+ 24 hours');
        $clientConnection->last_used    = new \DateTime($data['last_used'] ?? 'now');
        $clientConnection->created_ip   = $data['created_ip'] ?? '';
        $clientConnection->last_used_ip = $data['last_used_ip'] ?? '';
        return $clientConnection;
    }
}
