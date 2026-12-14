<?php

/**
 * @package         Joomla.MCP
 * @subpackage      com_mcp
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license         GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Joomla\Component\MCP\Api\Core;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Mcp\Server\InitializationState;
use Mcp\Server\Transport\Http\HttpSession;
use Mcp\Server\Transport\Http\SessionStoreInterface;

/**
 * Session store that keeps nothing between requests
 *
 * Clients of the handshake era (protocol revisions before 2026-07-28) expect a session id
 * after initialize and send it with every later request. The server does not need what such
 * a session would hold: every request is authenticated by its bearer token and no ability
 * depends on state of an earlier request. So any session id is answered with a session that
 * counts as initialized, and nothing is written to disk.
 *
 * @since  __DEPLOY_VERSION__
 */
final class StatelessSessionStore implements SessionStoreInterface
{
    /**
     * Constructor.
     *
     * @param string $protocolVersion The protocol revision of the current request
     *
     * @since  __DEPLOY_VERSION__
     */
    public function __construct(private readonly string $protocolVersion)
    {
    }

    /**
     * Return an initialized session for any session id
     *
     * @param string $sessionId The session id sent by the client
     *
     * @return  HttpSession
     *
     * @since   __DEPLOY_VERSION__
     */
    public function load(string $sessionId): HttpSession
    {
        return HttpSession::fromArray([
            'id'       => $sessionId,
            'state'    => 'active',
            'metadata' => [
                'mcp_server_session' => [
                    'initializationState'       => InitializationState::Initialized->value,
                    'negotiatedProtocolVersion' => $this->protocolVersion,
                ],
            ],
        ]);
    }

    /**
     * Keep nothing
     *
     * @param HttpSession $session The session
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function save(HttpSession $session): void
    {
    }

    /**
     * Keep nothing
     *
     * @param string $sessionId The session id
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function delete(string $sessionId): void
    {
    }
}
