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
 * Knows the custom fields of a site. The definition of a resource cannot name them: they are created by the
 * administrators of the site.
 *
 * @since  __DEPLOY_VERSION__
 */
interface CustomFieldProviderInterface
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
    public function getFields(string $context): array;
}
