<?php

/**
 * @package     Joomla.Administrator
 * @subpackage  com_fields
 *
 * @copyright   (C) 2017 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Fields\Administrator\Plugin;

use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Base plugin for all list based plugins
 *
 * @since  3.7.0
 */
class FieldsListPlugin extends FieldsPlugin
{
    /**
     * Transforms the field into a DOM XML element and appends it as a child on the given parent.
     *
     * @param   \stdClass    $field   The field.
     * @param   \DOMElement  $parent  The field node parent.
     * @param   Form         $form    The form.
     *
     * @return  ?\DOMElement
     *
     * @since   3.7.0
     */
    public function onCustomFieldsPrepareDom($field, \DOMElement $parent, Form $form)
    {
        $fieldNode = parent::onCustomFieldsPrepareDom($field, $parent, $form);

        if (!$fieldNode) {
            return $fieldNode;
        }

        $fieldNode->setAttribute('validate', 'options');

        foreach ($this->getOptionsFromField($field) as $value => $name) {
            $option              = new \DOMElement('option', htmlspecialchars($value, ENT_COMPAT, 'UTF-8'));
            $option->textContent = htmlspecialchars(Text::_($name), ENT_COMPAT, 'UTF-8');

            $element = $fieldNode->appendChild($option);
            $element->setAttribute('value', $value);
        }

        return $fieldNode;
    }

    /**
     * Returns an array of key values to put in a list from the given field.
     *
     * @param   \stdClass  $field  The field.
     *
     * @return  array
     *
     * @since   3.7.0
     */
    public function getOptionsFromField($field)
    {
        $data = [];

        // Fetch the options from the plugin
        $params = clone $this->params;
        $params->merge($field->fieldparams);

        foreach ($params->get('options', []) as $option) {
            $op               = (object) $option;
            $data[$op->value] = $op->name;
        }

        return $data;
    }

    /**
     * Describes the value the field stores: one of its options, or a list of them when several can be chosen.
     *
     * @param   object  $field  The field
     *
     * @return  array  The schema
     *
     * @since   __DEPLOY_VERSION__
     */
    public function getValueSchema(object $field): array
    {
        return $this->getOptionsSchema($field, (bool) $this->getFieldParams($field)->get('multiple'));
    }

    /**
     * Describes a choice among the options of the field. The values are listed, their labels are named in the
     * description.
     *
     * @param   object   $field     The field
     * @param   boolean  $multiple  Whether several options can be chosen
     *
     * @return  array  The schema
     *
     * @since   __DEPLOY_VERSION__
     */
    protected function getOptionsSchema(object $field, bool $multiple): array
    {
        $options = $this->getOptionsFromField($field);
        $schema  = ['type' => 'string'];
        $labels  = [];

        foreach ($options as $value => $label) {
            $schema['enum'][] = (string) $value;
            $labels[]         = $value . ' (' . $label . ')';
        }

        if (!$multiple) {
            return $schema + ($labels ? ['description' => 'Accepts: ' . implode(', ', $labels) . '.'] : []);
        }

        return ['type' => 'array', 'items' => $schema] + ($labels ? ['description' => 'Accepts: ' . implode(', ', $labels) . '.'] : []);
    }
}
