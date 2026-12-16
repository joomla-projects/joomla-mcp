<?php

/**
 * @package     Joomla.Platform
 * @subpackage  WebService
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\CMS\WebService\Definition\Attribute\Property;

/**
 * Marks the property of a resource that holds the values of its custom fields, by field name.
 *
 * The web services report these values next to the fields of the record and accept them under the key com_fields,
 * which is how the property is named.
 * A resource keeps them apart from its own fields: which fields exist is data of the site and not part of the
 * definition, and a field may be named like a field of the record.
 *
 * @since  __DEPLOY_VERSION__
 */
#[\Attribute(\Attribute::TARGET_PROPERTY)]
final readonly class CustomFields
{
    /**
     * @param string $context The context the fields are created for, such as com_content.article. Where it depends
     *                        on the record, it names the property that decides in braces: {extension}.categories.
     *
     * @since  __DEPLOY_VERSION__
     */
    public function __construct(public string $context)
    {
    }

    /**
     * Returns the context of the fields of a record.
     *
     * @param array<string, mixed> $record The data of the record
     *
     * @return string|null Null when the context depends on a property the record does not have. That is the case
     *                     where there is no record, as for a schema: the fields are not known then.
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getContext(array $record = []): ?string
    {
        $replacements = [];

        foreach ($record as $name => $value) {
            if (\is_string($value)) {
                $replacements['{' . $name . '}'] = $value;
            }
        }

        $context = strtr($this->context, $replacements);

        return str_contains($context, '{') ? null : $context;
    }
}
