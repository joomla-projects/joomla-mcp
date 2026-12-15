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
}
