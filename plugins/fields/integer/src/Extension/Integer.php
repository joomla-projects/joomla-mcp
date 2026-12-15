<?php

/**
 * @package     Joomla.Plugin
 * @subpackage  Fields.integer
 *
 * @copyright   (C) 2017 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Plugin\Fields\Integer\Extension;

use Joomla\Component\Fields\Administrator\Plugin\FieldsPlugin;
use Joomla\Event\SubscriberInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Fields Integer Plugin
 *
 * @since  3.7.0
 */
final class Integer extends FieldsPlugin implements SubscriberInterface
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
        $params = $this->getFieldParams($field);
        $schema = ['type' => 'integer'];

        if (is_numeric($params->get('first')) && is_numeric($params->get('last'))) {
            $schema['minimum'] = (int) min($params->get('first'), $params->get('last'));
            $schema['maximum'] = (int) max($params->get('first'), $params->get('last'));
        }

        return $params->get('multiple') ? ['type' => 'array', 'items' => $schema] : $schema;
    }
}
