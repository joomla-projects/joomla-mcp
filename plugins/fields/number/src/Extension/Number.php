<?php

/**
 * @package     Joomla.Plugin
 * @subpackage  Fields.number
 *
 * @copyright   (C) 2025 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Plugin\Fields\Number\Extension;

use Joomla\Component\Fields\Administrator\Plugin\FieldsPlugin;
use Joomla\Event\SubscriberInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Fields Number Plugin
 *
 * @since  6.0.0
 */
final class Number extends FieldsPlugin implements SubscriberInterface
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
        $schema = ['type' => 'number'];

        if (is_numeric($params->get('min'))) {
            $schema['minimum'] = (float) $params->get('min');
        }

        if (is_numeric($params->get('max'))) {
            $schema['maximum'] = (float) $params->get('max');
        }

        return $schema;
    }
}
