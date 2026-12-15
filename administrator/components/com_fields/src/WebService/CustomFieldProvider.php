<?php

/**
 * @package     Joomla.Administrator
 * @subpackage  com_fields
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Fields\Administrator\WebService;

use Joomla\CMS\Event\CustomFields\GetResourceSchemaEvent;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\WebService\Definition\CustomField\CustomFieldDefinition;
use Joomla\CMS\WebService\Definition\CustomField\CustomFieldProviderInterface;
use Joomla\Component\Fields\Administrator\Helper\FieldsHelper;
use Joomla\Event\DispatcherInterface;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Describes the custom fields of the site for the web services. What the value of a field looks like is asked
 * from the plugin that provides the type of the field.
 *
 * @since  __DEPLOY_VERSION__
 */
final class CustomFieldProvider implements CustomFieldProviderInterface
{
    /**
     * The fields that were described in this request, by context. A list of records asks for them once a record.
     *
     * @var    array<string, array<string, CustomFieldDefinition>>
     * @since  __DEPLOY_VERSION__
     */
    private array $definitions = [];

    /**
     * @param DispatcherInterface $dispatcher The dispatcher the plugins of the fields listen on.
     *
     * @since  __DEPLOY_VERSION__
     */
    public function __construct(private readonly DispatcherInterface $dispatcher)
    {
    }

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
        if (isset($this->definitions[$context])) {
            return $this->definitions[$context];
        }

        try {
            $fields = FieldsHelper::getFields($context);
        } catch (\Throwable) {
            // Without its fields a resource is still described and reported, only without their values
            return [];
        }

        PluginHelper::importPlugin('fields', null, true, $this->dispatcher);

        $definitions = [];

        foreach ($fields as $field) {
            $definition = $this->createDefinition($field);

            if ($definition !== null) {
                $definitions[$definition->name] = $definition;
            }
        }

        return $this->definitions[$context] = $definitions;
    }

    /**
     * Describes one field. A field whose plugin does not describe its value is described without a type: the
     * value is passed on as it is.
     *
     * @param object $field The field as the fields helper returns it
     *
     * @return CustomFieldDefinition|null Null for a field that stores no value
     *
     * @since  __DEPLOY_VERSION__
     */
    public function createDefinition(object $field): ?CustomFieldDefinition
    {
        if (($field->name ?? '') === '') {
            return null;
        }

        $event = new GetResourceSchemaEvent('onCustomFieldsGetResourceSchema', ['subject' => $field]);
        $this->dispatcher->dispatch($event->getName(), $event);

        $schema = $event->getArgument('result', [])[0] ?? [];

        if (($schema['type'] ?? null) === 'null') {
            return null;
        }

        // The label and the description of the field say what the value means, the plugin how it is written
        $description = trim(implode(' ', array_filter([
            rtrim(trim((string) ($field->label ?? $field->title ?? '')), '.') . '.',
            trim(strip_tags((string) ($field->description ?? ''))),
            $schema === [] ? 'A field of the type ' . ($field->type ?? '') . '.' : ($schema['description'] ?? ''),
        ])));

        unset($schema['description']);

        if ($description !== '.') {
            $schema['description'] = $description;
        }

        return new CustomFieldDefinition((string) $field->name, $schema, (bool) ($field->required ?? false));
    }
}
