<?php

/**
 * @package     Joomla.UnitTest
 * @subpackage  Event
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Tests\Unit\Libraries\Cms\Event\MCP;

use Joomla\CMS\Event\MCP\RegisterAbilitiesEvent;
use Joomla\CMS\MCP\Resource\ResourceInterface;
use Joomla\CMS\MCP\Tool\ToolInterface;
use Joomla\Tests\Unit\UnitTestCase;

/**
 * Test class for the event that collects MCP abilities.
 *
 * @since  __DEPLOY_VERSION__
 */
class RegisterAbilitiesEventTest extends UnitTestCase
{
    /**
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function testItCollectsAbilitiesInTheOrderTheyWereAdded(): void
    {
        $tool     = $this->createMock(ToolInterface::class);
        $resource = $this->createMock(ResourceInterface::class);
        $event    = new RegisterAbilitiesEvent();

        $event->addAbility($tool);
        $event->addAbility($resource);

        $this->assertSame('onMcpRegisterAbilities', $event->getName());
        $this->assertSame([$tool, $resource], $event->getAbilities());
    }
}
