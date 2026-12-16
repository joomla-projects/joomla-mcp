<?php

namespace Joomla\Tests\Unit\Component\MCP\Api\Tool\Fixture\Broken\Controller;

use Joomla\CMS\WebService\Operation\Attribute\ResourceOperations;

/**
 * A controller that announces operations but brings no resource definition along.
 */
#[ResourceOperations]
final class OrphansController
{
}
