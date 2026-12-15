<?php

/**
 * @package     Joomla.Administrator
 * @subpackage  com_fields
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Fields\Administrator\WebService;

use Joomla\CMS\WebService\Definition\CustomField\CustomFieldDefinition;
use Joomla\CMS\WebService\Definition\CustomField\CustomFieldProviderInterface;
use Joomla\Component\Fields\Administrator\Helper\FieldsHelper;
use Joomla\Registry\Registry;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Describes the custom fields of the site for the web services: what the value of each field looks like.
 *
 * @since  __DEPLOY_VERSION__
 */
final class CustomFieldProvider implements CustomFieldProviderInterface
{
    /**
     * Returns the fields of a context the current user can see.
     *
     * @param string $context The context, such as com_content.article
     *
     * @return array<string, CustomFieldDefinition> The fields by name
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getFields(string $context): array
    {
        try {
            $fields = FieldsHelper::getFields($context);
        } catch (\Throwable) {
            // Without its fields a resource is still described and reported, only without their values
            return [];
        }

        $definitions = [];

        foreach ($fields as $field) {
            $definition = $this->createDefinition($field);

            if ($definition !== null) {
                $definitions[$definition->name] = $definition;
            }
        }

        return $definitions;
    }

    /**
     * Describes one field. The types of the core are known here; the value of any other type is described as it
     * is, without a type.
     *
     * @param object $field The field as the fields helper returns it
     *
     * @return CustomFieldDefinition|null Null for a field that holds no value
     *
     * @since  __DEPLOY_VERSION__
     */
    public function createDefinition(object $field): ?CustomFieldDefinition
    {
        $type   = (string) ($field->type ?? '');
        $params = ($field->fieldparams ?? null) instanceof Registry ? $field->fieldparams : new Registry($field->fieldparams ?? []);

        // A note only shows a text in the form
        if ($type === 'note' || ($field->name ?? '') === '') {
            return null;
        }

        $multiple = (bool) $params->get('multiple', false);
        $hint     = '';

        switch ($type) {
            case 'text':
            case 'textarea':
            case 'imagelist':
                $schema = ['type' => 'string'];
                break;

            case 'editor':
                $schema = ['type' => 'string'];
                $hint   = 'HTML.';
                break;

            case 'url':
                $schema = ['type' => 'string', 'format' => 'uri'];
                break;

            case 'color':
                $schema = ['type' => 'string'];
                $hint   = 'A colour such as #ff0000.';
                break;

            case 'calendar':
                $schema = ['type' => 'string'];
                $hint   = 'A date in the form YYYY-MM-DD' . ((bool) $params->get('showtime', false) ? ' HH:MM:SS.' : '.');
                break;

            case 'integer':
                $schema = ['type' => 'integer'];

                if (is_numeric($params->get('first')) && is_numeric($params->get('last'))) {
                    $schema['minimum'] = (int) min($params->get('first'), $params->get('last'));
                    $schema['maximum'] = (int) max($params->get('first'), $params->get('last'));
                }

                $schema = $multiple ? ['type' => 'array', 'items' => $schema] : $schema;
                break;

            case 'number':
                $schema = ['type' => 'number'];

                foreach (['min' => 'minimum', 'max' => 'maximum'] as $param => $keyword) {
                    if (is_numeric($params->get($param))) {
                        $schema[$keyword] = (float) $params->get($param);
                    }
                }

                break;

            case 'user':
                $schema = ['type' => 'integer'];
                $hint   = 'The identifier of a user.';
                break;

            case 'usergrouplist':
                $schema = $multiple ? ['type' => 'array', 'items' => ['type' => 'integer']] : ['type' => 'integer'];
                $hint   = $multiple ? 'The identifiers of user groups.' : 'The identifier of a user group.';
                break;

            case 'list':
            case 'radio':
            case 'checkboxes':
                $options = [];

                foreach ((array) $params->get('options', []) as $option) {
                    $option                           = (object) $option;
                    $options[(string) $option->value] = (string) ($option->name ?? $option->value);
                }

                $schema = ['type' => 'string'];

                if ($options !== []) {
                    $schema['enum'] = array_map('strval', array_keys($options));
                    $hint           = 'Accepts: ' . implode(', ', array_map(
                        static fn ($value, string $label): string => $value . ' (' . $label . ')',
                        array_keys($options),
                        $options,
                    )) . '.';
                }

                if ($type === 'checkboxes' || ($type === 'list' && $multiple)) {
                    $schema = ['type' => 'array', 'items' => $schema];
                }

                break;

            case 'media':
                $schema = [
                    'type'       => 'object',
                    'properties' => [
                        'imagefile' => ['type' => 'string', 'description' => 'The path of the image, such as images/photo.jpg.'],
                        'alt_text'  => ['type' => 'string', 'description' => 'The alternative text of the image.'],
                    ],
                ];
                break;

            default:
                // A subform, an SQL field or the field of an extension: the value is passed on as it is
                $schema = [];
                $hint   = 'A field of the type ' . $type . '.';
        }

        $description = trim(implode(' ', array_filter([
            rtrim(trim((string) ($field->label ?? $field->title ?? '')), '.') . '.',
            trim(strip_tags((string) ($field->description ?? ''))),
            $hint,
        ])));

        if ($description !== '.') {
            $schema['description'] = $description;
        }

        return new CustomFieldDefinition((string) $field->name, $schema, (bool) ($field->required ?? false));
    }
}
