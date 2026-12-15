<?php

/**
 * @package     Joomla.Plugin
 * @subpackage  Fields.usergrouplist
 *
 * @copyright   (C) 2017 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Plugin\Fields\UsergroupList\Extension;

use Joomla\Component\Fields\Administrator\Plugin\FieldsPlugin;
use Joomla\Event\SubscriberInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Fields UsergroupList Plugin
 *
 * @since  3.7.0
 */
final class UsergroupList extends FieldsPlugin implements SubscriberInterface
{
    /**
     * Describes the value of the field in the schema of a web service resource, as it is written.
     *
     * @param   object  $field  The field
     *
     * @return  array  The schema; empty when the value is not described
     *
     * @since   __DEPLOY_VERSION__
     */
    public function getResourceSchema(object $field): array
    {
        if ($this->getFieldParams($field)->get('multiple')) {
            return ['type' => 'array', 'items' => ['type' => 'integer'], 'description' => 'The identifiers of user groups.'];
        }

        return ['type' => 'integer', 'description' => 'The identifier of a user group.'];
    }
}
