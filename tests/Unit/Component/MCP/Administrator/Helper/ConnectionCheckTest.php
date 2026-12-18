<?php

/**
 * @package     Joomla.UnitTest
 * @subpackage  Mcp
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Tests\Unit\Component\MCP\Administrator\Helper;

use Joomla\Component\MCP\Administrator\Helper\ConnectionCheck;
use Joomla\Http\Http;
use Joomla\Http\Response;
use Joomla\Tests\Unit\UnitTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Test class for the MCP connection check.
 *
 * @package     Joomla.UnitTest
 * @subpackage  Mcp
 * @since       __DEPLOY_VERSION__
 */
class ConnectionCheckTest extends UnitTestCase
{
    private const URL = 'https://example.org/api/index.php/v1/mcp';

    /**
     * The check sends an initialize request with the client token.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function testSendsInitializeRequestWithToken(): void
    {
        $http = $this->createMock(Http::class);
        $http->expects($this->once())
            ->method('post')
            ->with(
                self::URL,
                $this->callback(fn (string $body): bool => json_decode($body)->method === 'initialize'),
                $this->callback(fn (array $headers): bool => $headers['Authorization'] === 'Bearer secret')
            )
            ->willReturn($this->response(200, '{"jsonrpc":"2.0","id":1,"result":{"serverInfo":{"name":"Joomla MCP Server"}}}'));

        $this->assertSame(
            ['type' => 'message', 'key' => 'COM_MCP_CONNECTION_OK', 'args' => [self::URL]],
            (new ConnectionCheck($http))->run(self::URL, 'secret')
        );
    }

    /**
     * Every kind of failure is reported with its own cause.
     *
     * @param   integer   $status   The HTTP status
     * @param   string    $body     The response body
     * @param   array     $headers  The response headers
     * @param   string    $cause    The expected cause
     * @param   string[]  $args     The expected arguments after the URL
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    #[DataProvider('failures')]
    public function testNamesTheCauseOfAFailure(int $status, string $body, array $headers, string $cause, array $args = []): void
    {
        $http = $this->createStub(Http::class);
        $http->method('post')->willReturn($this->response($status, $body, $headers));

        $this->assertSame(
            ['type' => 'error', 'key' => 'COM_MCP_CONNECTION_ERROR_' . $cause, 'args' => [self::URL, ...$args]],
            (new ConnectionCheck($http))->run(self::URL, 'secret')
        );
    }

    /**
     * Data provider for the failures.
     *
     * @return  array
     *
     * @since   __DEPLOY_VERSION__
     */
    public static function failures(): array
    {
        return [
            'redirect'                  => [301, '', ['location' => ['https://www.example.org/']], 'REDIRECT', ['https://www.example.org/']],
            'header removed'            => [401, '{"error":"Unauthorized","message":"Missing authentication token"}', [], 'TOKEN_MISSING'],
            'token refused'             => [401, '{"error":"Unauthorized","message":"Invalid or expired token"}', [], 'TOKEN_INVALID'],
            'password of the webserver' => [401, '<h1>401 Unauthorized</h1>', [], 'PASSWORD'],
            'firewall'                  => [403, '<h1>Forbidden</h1>', [], 'FORBIDDEN'],
            'path unknown'              => [404, '<h1>Not Found</h1>', [], 'NOT_FOUND', ['404']],
            'plugin disabled'           => [406, 'Could not match accept header', [], 'NOT_FOUND', ['406']],
            'server error'              => [500, '{"error":"Internal Server Error"}', [], 'SERVER_ERROR', ['500']],
            'another page'              => [200, '<html></html>', [], 'UNEXPECTED', ['200']],
            'other JSON'                => [200, '"pong"', [], 'UNEXPECTED', ['200']],
        ];
    }

    /**
     * A failing request is reported with the message of the HTTP client.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function testReportsAnUnreachableSite(): void
    {
        $http = $this->createStub(Http::class);
        $http->method('post')->willThrowException(new \RuntimeException('Could not resolve host'));

        $this->assertSame(
            ['type' => 'error', 'key' => 'COM_MCP_CONNECTION_ERROR_UNREACHABLE', 'args' => [self::URL, 'Could not resolve host']],
            (new ConnectionCheck($http))->run(self::URL, 'secret')
        );
    }

    /**
     * Create a response.
     *
     * @param   integer  $status   The HTTP status
     * @param   string   $body     The body
     * @param   array    $headers  The headers
     *
     * @return  Response
     *
     * @since   __DEPLOY_VERSION__
     */
    private function response(int $status, string $body, array $headers = []): Response
    {
        $response = new Response('php://memory', $status, $headers);
        $response->getBody()->write($body);

        return $response;
    }
}
