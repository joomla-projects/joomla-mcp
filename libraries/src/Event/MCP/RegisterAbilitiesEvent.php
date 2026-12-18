<?php

/**
 * @package         Joomla.MCP
 * @subpackage      com_mcp
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license         GNU General Public License version 2 or later; see LICENSE.txt
 */

declare(strict_types=1);

namespace Joomla\CMS\Event\MCP;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\MCP\Prompt\PromptInterface;
use Joomla\CMS\MCP\Resource\ResourceInterface;
use Joomla\CMS\MCP\Resource\ResourceTemplateInterface;
use Joomla\CMS\MCP\Tool\ToolInterface;
use Joomla\Event\Event;

/**
 * Collects the tools, resources, resource templates and prompts plugins offer to the MCP server.
 *
 * The event only gathers what is registered. The MCP server decides what to do with it, so a plugin does not depend
 * on the component that runs the server.
 *
 * @since  __DEPLOY_VERSION__
 */
class RegisterAbilitiesEvent extends Event
{
    /**
     * @var    array<int, PromptInterface|ResourceInterface|ResourceTemplateInterface|ToolInterface>
     * @since  __DEPLOY_VERSION__
     */
    private array $abilities = [];

    /**
     * @since  __DEPLOY_VERSION__
     */
    public function __construct()
    {
        parent::__construct('onMcpRegisterAbilities');
    }

    /**
     * Offers an ability to the MCP server.
     *
     * @param   PromptInterface|ResourceInterface|ResourceTemplateInterface|ToolInterface  $ability  The ability
     *
     * @return  void
     *
     * @since   __DEPLOY_VERSION__
     */
    public function addAbility(PromptInterface|ResourceInterface|ResourceTemplateInterface|ToolInterface $ability): void
    {
        $this->abilities[] = $ability;
    }

    /**
     * Returns the registered abilities in the order they were added.
     *
     * @return  array<int, PromptInterface|ResourceInterface|ResourceTemplateInterface|ToolInterface>
     *
     * @since   __DEPLOY_VERSION__
     */
    public function getAbilities(): array
    {
        return $this->abilities;
    }
}
