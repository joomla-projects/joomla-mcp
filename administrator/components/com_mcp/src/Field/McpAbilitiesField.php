<?php

/**
 * @package     Joomla.Administrator
 * @subpackage  com_mcp
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\MCP\Administrator\Field;

use Joomla\CMS\Event\MCP\RegisterAbilitiesEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Component\MCP\Api\Core\AbilityRegistry;
use Joomla\Event\DispatcherInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * List of one kind of ability registered by enabled MCP plugins.
 *
 * @since  __DEPLOY_VERSION__
 */
abstract class McpAbilitiesField extends ListField
{
    /**
     * Get the registered abilities as list options.
     *
     * @return  array
     *
     * @since  __DEPLOY_VERSION__
     */
    protected function getOptions()
    {
        $dispatcher = Factory::getContainer()->get(DispatcherInterface::class);
        $registry   = new AbilityRegistry();

        PluginHelper::importPlugin('mcp', null, true, $dispatcher);
        $event = new RegisterAbilitiesEvent();
        $dispatcher->dispatch($event->getName(), $event);

        foreach ($event->getAbilities() as $ability) {
            $registry->addAbility($ability);
        }

        $abilities = $this->getAbilities($registry);
        $options   = parent::getOptions();
        ksort($abilities);

        foreach ($abilities as $key => $label) {
            $options[] = HTMLHelper::_('select.option', $key, $label);
        }

        return $options;
    }

    /**
     * Get the abilities this field lists.
     *
     * @param   AbilityRegistry  $registry  The registered abilities
     *
     * @return  array<string, string>  The label of each ability, by the key a client selects it with
     *
     * @since  __DEPLOY_VERSION__
     */
    abstract protected function getAbilities(AbilityRegistry $registry): array;
}
