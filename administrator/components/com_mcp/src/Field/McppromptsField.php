<?php

/**
 * @package     Joomla.Administrator
 * @subpackage  com_mcp
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\MCP\Administrator\Field;

use Joomla\Component\MCP\Api\Core\AbilityRegistry;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * List of prompts registered by enabled MCP plugins.
 *
 * @since  __DEPLOY_VERSION__
 */
class McppromptsField extends McpAbilitiesField
{
    /**
     * The form field type.
     *
     * @var    string
     * @since  __DEPLOY_VERSION__
     */
    protected $type = 'Mcpprompts';

    /**
     * Get the abilities this field lists.
     *
     * @param   AbilityRegistry  $registry  The registered abilities
     *
     * @return  array<string, string>  The label of each ability, by the key a client selects it with
     *
     * @since  __DEPLOY_VERSION__
     */
    protected function getAbilities(AbilityRegistry $registry): array
    {
        $names = array_keys($registry->getPrompts());

        return array_combine($names, $names);
    }
}
