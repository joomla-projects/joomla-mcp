<?php

/**
 * @package     Joomla.UnitTest
 * @subpackage  com_mcp
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Tests\Unit\Component\MCP\Api\Tool;

use Joomla\CMS\MCP\Resource\ResourceInterface;
use Joomla\CMS\MCP\Resource\ResourceResult;
use Joomla\CMS\User\User;
use Joomla\Plugin\MCP\Joomla\Tool\ResourceRead\ResourceReadTool;
use PHPUnit\Framework\TestCase;

final class ResourceReadToolTest extends TestCase
{
    private function resource(bool $authorised): ResourceInterface
    {
        $resource = $this->createStub(ResourceInterface::class);
        $resource->method('getTitle')->willReturn('System information');
        $resource->method('isAuthorised')->willReturn($authorised);
        $resource->method('read')->willReturn(ResourceResult::text('joomla://com_admin/sysinfo', 'Joomla 6.2'));

        return $resource;
    }

    public function testTheToolReturnsWhatTheResourceReturns(): void
    {
        $result = (new ResourceReadTool($this->resource(true), 'getSysInfo', 'Describes the site.'))->execute([]);

        self::assertFalse($result->isError());
        self::assertSame('Joomla 6.2', $result->getContent()[0]->text);
    }

    public function testTheToolIsOfferedToWhoeverMayReadTheResource(): void
    {
        // Otherwise the tool would hand out what the resource keeps to itself, such as the global configuration.
        $user = $this->createStub(User::class);

        self::assertTrue((new ResourceReadTool($this->resource(true), 'getSysInfo', ''))->isAuthorised($user));
        self::assertFalse((new ResourceReadTool($this->resource(false), 'getSysInfo', ''))->isAuthorised($user));
    }

    public function testTheToolIsAnnouncedAsReadOnly(): void
    {
        $schema = (new ResourceReadTool($this->resource(true), 'getSysInfo', 'Describes the site.'))->getSchema();

        self::assertSame('System information', $schema['title']);
        self::assertSame('Describes the site.', $schema['description']);
        self::assertTrue($schema['annotations']['readOnlyHint']);
        self::assertFalse($schema['annotations']['destructiveHint']);
    }
}
