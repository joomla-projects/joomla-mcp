<?php

/**
 * @package     Joomla.UnitTest
 * @subpackage  Mcp
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Tests\Unit\Component\MCP\Api\Core;

use Joomla\Component\MCP\Api\Core\StatelessSessionStore;
use Joomla\Tests\Unit\UnitTestCase;
use Mcp\Server\Transport\Http\HttpSession;

/**
 * Test class for the stateless MCP session store.
 *
 * @package     Joomla.UnitTest
 * @subpackage  Mcp
 * @since       __DEPLOY_VERSION__
 */
class StatelessSessionStoreTest extends UnitTestCase
{
    /**
     * Any session id is answered with an active, initialized session of the requested revision.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function testLoadReturnsInitializedSessionForAnyId(): void
    {
        $session = (new StatelessSessionStore('2025-06-18'))->load('never-seen-before');

        $this->assertSame('never-seen-before', $session->getId());
        $this->assertTrue($session->isActive());
        $this->assertTrue($session->isInitialized());
        $this->assertFalse($session->isExpired(1800));
        $this->assertSame('2025-06-18', $session->getMetadata('mcp_server_session')['negotiatedProtocolVersion']);
    }

    /**
     * Saving and deleting keep no state: a saved session's metadata is gone on the next load.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function testSaveAndDeleteKeepNothing(): void
    {
        $store   = new StatelessSessionStore('2025-06-18');
        $session = new HttpSession('abc');
        $session->setMetadata('marker', 'kept');

        $store->save($session);
        $store->delete('abc');

        $this->assertNull($store->load('abc')->getMetadata('marker'));
    }
}
