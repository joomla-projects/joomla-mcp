<?php

/**
 * @package     Joomla.UnitTest
 * @subpackage  Mcp
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Tests\Unit\Component\MCP\Api\Core;

use Joomla\CMS\MCP\Resource\ResourceTemplateInterface;
use Joomla\CMS\MCP\Tool\ToolInterface;
use Joomla\CMS\MCP\Tool\ToolResult;
use Joomla\CMS\User\User;
use Joomla\Component\MCP\Api\Core\AbilityRegistry;
use Joomla\Component\MCP\Api\Exception\AbilityNotFoundException;
use Joomla\Tests\Unit\UnitTestCase;
use Psr\Log\LoggerInterface;

/**
 * Test class for the AbilityRegistry.
 *
 * @package     Joomla.UnitTest
 * @subpackage  Mcp
 * @since       __DEPLOY_VERSION__
 */
class AbilityRegistryTest extends UnitTestCase
{
    /**
     * Build a tool mock reporting the given name.
     *
     * @param string $name  The tool name
     *
     * @return ToolInterface
     *
     * @since  __DEPLOY_VERSION__
     */
    private function createTool(string $name): ToolInterface
    {
        $tool = $this->createMock(ToolInterface::class);
        $tool->method('getName')->willReturn($name);

        return $tool;
    }

    /**
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function testAddAbilityRegistersTool(): void
    {
        $registry = new AbilityRegistry();
        $tool     = $this->createTool('article.get');

        $registry->addAbility($tool);

        $this->assertSame($tool, $registry->getTool('article.get'));
    }

    /**
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function testAddAbilityKeepsDistinctKeys(): void
    {
        $registry = new AbilityRegistry();

        $registry->addAbility($this->createTool('article.get'));
        $registry->addAbility($this->createTool('article.save'));

        $this->assertCount(2, $registry->getTools());
    }

    /**
     * A duplicate key is logged and ignored, the first registration is kept, and unrelated abilities still register.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function testAddAbilityLogsAndSkipsDuplicateKey(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())
            ->method('warning')
            ->with($this->stringContains('article.get'));

        $registry = new AbilityRegistry($logger);
        $first    = $this->createTool('article.get');

        $registry->addAbility($first);
        $registry->addAbility($this->createTool('article.get'));
        $registry->addAbility($this->createTool('article.save'));

        $this->assertSame($first, $registry->getTool('article.get'));
        $this->assertCount(2, $registry->getTools());
    }

    /**
     * Build a tool that authorises only users it is told to.
     *
     * @param string  $name     The tool name
     * @param boolean $allowed  Whether the tool authorises the user
     *
     * @return ToolInterface
     *
     * @since  __DEPLOY_VERSION__
     */
    private function createRestrictedTool(string $name, bool $allowed): ToolInterface
    {
        return new class ($name, $allowed) implements ToolInterface {
            public function __construct(private readonly string $name, private readonly bool $allowed)
            {
            }

            public function getName(): string
            {
                return $this->name;
            }

            public function getSchema(): array
            {
                return [];
            }

            public function execute(array $params): ToolResult
            {
                return ToolResult::text('');
            }

            public function isAuthorised(User $user): bool
            {
                return $this->allowed;
            }
        };
    }

    /**
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function testForUserKeepsOnlyAuthorisedAbilities(): void
    {
        $registry = new AbilityRegistry();
        $registry->addAbility($this->createRestrictedTool('allowed', true));
        $registry->addAbility($this->createRestrictedTool('denied', false));

        $filtered = $registry->forUser($this->createMock(User::class));

        $this->assertSame(['allowed'], array_keys($filtered->getTools()));
        $this->assertCount(2, $registry->getTools(), 'The original registry is left untouched.');
    }

    /**
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function testAnUnauthorisedToolIsReportedAsUnknown(): void
    {
        $registry = new AbilityRegistry();
        $registry->addAbility($this->createRestrictedTool('denied', false));

        $this->expectException(AbilityNotFoundException::class);

        $registry->forUser($this->createMock(User::class))->getTool('denied');
    }

    /**
     * Build a resource template mock for the given URI template.
     *
     * @param string $name         The template name
     * @param string $uriTemplate  The URI template
     *
     * @return ResourceTemplateInterface
     *
     * @since  __DEPLOY_VERSION__
     */
    private function createTemplate(string $name, string $uriTemplate): ResourceTemplateInterface
    {
        $template = $this->createMock(ResourceTemplateInterface::class);
        $template->method('getName')->willReturn($name);
        $template->method('getUriTemplate')->willReturn($uriTemplate);

        return $template;
    }

    /**
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function testAUriIsMatchedToItsTemplate(): void
    {
        $registry = new AbilityRegistry();
        $articles = $this->createTemplate('article', 'joomla://content/article/{id}');
        $files    = $this->createTemplate('file', 'joomla://media/{+path}');
        $registry->addAbility($articles);
        $registry->addAbility($files);

        $this->assertSame([$articles, ['id' => '42']], $registry->matchResourceTemplate('joomla://content/article/42'));
        $this->assertSame(
            [$files, ['path' => 'images/a b.png']],
            $registry->matchResourceTemplate('joomla://media/images/a%20b.png')
        );
    }

    /**
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function testAUriNoTemplateCoversIsNotFound(): void
    {
        $registry = new AbilityRegistry();
        $registry->addAbility($this->createTemplate('article', 'joomla://content/article/{id}'));

        $this->expectException(AbilityNotFoundException::class);

        // {id} stands for a single path segment.
        $registry->matchResourceTemplate('joomla://content/article/42/history');
    }

    /**
     * A template the read path cannot match must not be advertised.
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function testATemplateWithUnsupportedSyntaxIsIgnored(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects($this->once())->method('warning');

        $registry = new AbilityRegistry($logger);
        $registry->addAbility($this->createTemplate('search', 'joomla://content/articles{?search}'));

        $this->assertSame([], $registry->getResourceTemplates());
    }
}
