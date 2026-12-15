<?php

/**
 * @package     Joomla.Platform
 * @subpackage  WebService
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\CMS\WebService\Definition\CustomField;

/**
 * What a web service takes and returns for one custom field.
 *
 * The schema describes the value as it is written. The web services report what is stored instead: numbers as
 * text, a media field as JSON text, and for a field with options the chosen values together with their labels.
 * The definition brings a reported value into the written form, so a client reads what it would write.
 *
 * @since  __DEPLOY_VERSION__
 */
final readonly class CustomFieldDefinition
{
    /**
     * @param string               $name     The name of the field, which is the key of its value.
     * @param array<string, mixed> $schema   The JSON schema of the value as it is written. Without a type, any
     *                                       value is taken.
     * @param bool                 $required Whether a new record needs a value for the field.
     *
     * @since  __DEPLOY_VERSION__
     */
    public function __construct(public string $name, public array $schema, public bool $required = false)
    {
    }

    /**
     * Describes the value as it is reported. It differs from the written one in a single point: a field without
     * a value reports none.
     *
     * @return array<string, mixed>
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getReportedSchema(): array
    {
        $schema = $this->schema;

        if (!\is_string($schema['type'] ?? null) || $schema['type'] === 'array') {
            return $schema;
        }

        $schema['type'] = [$schema['type'], 'null'];

        if (isset($schema['enum'])) {
            $schema['enum'][] = null;
        }

        return $schema;
    }

    /**
     * Brings the value a web service reports into the form the schema describes.
     *
     * @param mixed $value The value the web service reports
     *
     * @since  __DEPLOY_VERSION__
     */
    public function convertReportedValue(mixed $value): mixed
    {
        return $this->convertValue($value, $this->schema);
    }

    /**
     * @param array<string, mixed> $schema
     */
    private function convertValue(mixed $value, array $schema): mixed
    {
        $type = $schema['type'] ?? null;

        if (!\is_string($type)) {
            return $value;
        }

        if ($type === 'array') {
            return $this->convertList($value, $schema['items'] ?? []);
        }

        // A field with options reports the chosen value as the key of its label
        if (\is_array($value) && $type !== 'object') {
            $value = $value === [] ? null : (array_is_list($value) ? $value[0] : array_key_first($value));
        }

        if ($value === null || ($value === '' && $type !== 'string')) {
            return null;
        }

        return match ($type) {
            'integer' => is_numeric($value) ? (int) $value : $value,
            'number'  => is_numeric($value) ? (float) $value : $value,
            'string'  => \is_scalar($value) ? (string) $value : $value,
            'object'  => $this->convertObject($value),
            default   => $value,
        };
    }

    /**
     * @param array<string, mixed> $itemSchema
     *
     * @return list<mixed>
     */
    private function convertList(mixed $value, array $itemSchema): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        if (!\is_array($value)) {
            $value = [$value];
        }

        // Options are reported as value => label, plain lists as they are
        $values = array_is_list($value) ? $value : array_keys($value);

        return array_map(fn (mixed $item): mixed => $this->convertValue($item, $itemSchema), $values);
    }

    /**
     * A media field stores its value as JSON text.
     */
    private function convertObject(mixed $value): mixed
    {
        if (\is_string($value)) {
            $decoded = json_decode($value, true);

            return \is_array($decoded) ? $decoded : null;
        }

        return $value;
    }
}
