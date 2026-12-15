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
 * Brings the value a web service reports for a custom field into the form its schema describes, which is the form
 * the web service accepts.
 *
 * The web services report what is stored: numbers as text, a media field as JSON text, and for a field with options
 * the chosen values together with their labels.
 *
 * @since  __DEPLOY_VERSION__
 */
final class CustomFieldValues
{
    /**
     * Converts a reported value.
     *
     * @param mixed                $value  The value the web service reports
     * @param array<string, mixed> $schema The schema of the value as it is written
     *
     * @since  __DEPLOY_VERSION__
     */
    public function fromWebService(mixed $value, array $schema): mixed
    {
        $type = $schema['type'] ?? null;

        if (!\is_string($type)) {
            return $value;
        }

        if ($type === 'array') {
            return $this->toList($value, $schema['items'] ?? []);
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
            'object'  => $this->toObject($value),
            default   => $value,
        };
    }

    /**
     * Describes the value as it is reported: a field without a value reports none.
     *
     * @param array<string, mixed> $schema The schema of the value as it is written
     *
     * @return array<string, mixed>
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getReportedSchema(array $schema): array
    {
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
     * @param array<string, mixed> $itemSchema
     *
     * @return list<mixed>
     */
    private function toList(mixed $value, array $itemSchema): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        if (!\is_array($value)) {
            $value = [$value];
        }

        // Options are reported as value => label, plain lists as they are
        $values = array_is_list($value) ? $value : array_keys($value);

        return array_map(fn (mixed $item): mixed => $this->fromWebService($item, $itemSchema), $values);
    }

    private function toObject(mixed $value): mixed
    {
        if (\is_string($value)) {
            $decoded = json_decode($value, true);

            return \is_array($decoded) ? $decoded : null;
        }

        return $value;
    }
}
