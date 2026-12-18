<?php

/**
 * @package     Joomla.Administrator
 * @subpackage  com_mcp
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Joomla\Component\MCP\Administrator\Helper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\Http\Http;

/**
 * Calls the MCP endpoint the way an MCP client does and names the likely cause when that fails.
 *
 * @since  __DEPLOY_VERSION__
 */
final class ConnectionCheck
{
    /**
     * The first request of an MCP client.
     *
     * @var    string
     * @since  __DEPLOY_VERSION__
     */
    private const INITIALIZE = '{"jsonrpc":"2.0","id":1,"method":"initialize","params":{"protocolVersion":"2025-11-25",'
        . '"capabilities":{},"clientInfo":{"name":"joomla-connection-test","version":"1.0"}}}';

    /**
     * Constructor.
     *
     * @param   Http  $http  The HTTP client. It must not follow redirects, so that a redirect is reported
     *                       and the token is never sent to another address.
     *
     * @since   __DEPLOY_VERSION__
     */
    public function __construct(private readonly Http $http)
    {
    }

    /**
     * Run the check.
     *
     * @param   string  $url    The absolute URL of the endpoint
     * @param   string  $token  The client token
     *
     * @return  array  ['type' => message type, 'key' => language key, 'args' => string[]]
     *
     * @since   __DEPLOY_VERSION__
     */
    public function run(string $url, string $token): array
    {
        $headers = [
            'Accept'        => 'application/json, text/event-stream',
            'Authorization' => 'Bearer ' . $token,
            'Content-Type'  => 'application/json',
        ];

        try {
            $response = $this->http->post($url, self::INITIALIZE, $headers, 10);
        } catch (\RuntimeException $e) {
            return $this->error('UNREACHABLE', $url, $e->getMessage());
        }

        $status = $response->getStatusCode();
        $body   = json_decode((string) $response->getBody(), true);

        if ($status === 200 && isset($body['result']['serverInfo'])) {
            return ['type' => 'message', 'key' => 'COM_MCP_CONNECTION_OK', 'args' => [$url]];
        }

        // Without the MCP route, the Joomla API refuses the Accept header of an MCP client with a 406
        return match (true) {
            $status >= 300 && $status < 400 => $this->error('REDIRECT', $url, $response->getHeaderLine('Location')),
            $status === 401                 => $this->unauthorized($url, $body['message'] ?? null),
            $status === 403                 => $this->error('FORBIDDEN', $url),
            \in_array($status, [404, 406])  => $this->error('NOT_FOUND', $url, (string) $status),
            $status >= 500                  => $this->error('SERVER_ERROR', $url, (string) $status),
            default                         => $this->error('UNEXPECTED', $url, (string) $status),
        };
    }

    /**
     * Tell a refusal by the endpoint from a password in front of it.
     *
     * @param   string  $url      The absolute URL of the endpoint
     * @param   mixed   $message  The message in the answer, if any
     *
     * @return  array
     *
     * @since   __DEPLOY_VERSION__
     */
    private function unauthorized(string $url, mixed $message): array
    {
        return match ($message) {
            'Missing authentication token' => $this->error('TOKEN_MISSING', $url),
            'Invalid or expired token'     => $this->error('TOKEN_INVALID', $url),
            default                        => $this->error('PASSWORD', $url),
        };
    }

    /**
     * Build an error result.
     *
     * @param   string  $cause    The last part of the language key
     * @param   string  ...$args  The values for the language string
     *
     * @return  array
     *
     * @since   __DEPLOY_VERSION__
     */
    private function error(string $cause, string ...$args): array
    {
        return ['type' => 'error', 'key' => 'COM_MCP_CONNECTION_ERROR_' . $cause, 'args' => $args];
    }
}
