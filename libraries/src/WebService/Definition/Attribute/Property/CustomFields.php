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
 * The web services report these values next to the fields of the record and accept them under a key of their own.
 * A resource keeps them apart from its own fields: which fields exist is data of the site and not part of the
 * definition, and a field may be named like a field of the record.
 *
 * @since  __DEPLOY_VERSION__
 */
#[\Attribute(\Attribute::TARGET_PROPERTY)]
final readonly class CustomFields
{
    /**
     * @param string $context       The context the fields are created for, such as com_content.article.
     * @param string $transportName The key the web service accepts the values under.
     *
     * @since  __DEPLOY_VERSION__
     */
    public function __construct(public string $context, public string $transportName = 'com_fields')
    {
    }
}
