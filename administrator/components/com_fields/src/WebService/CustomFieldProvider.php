<?php

/**
 * @package     Joomla.Administrator
 * @subpackage  com_fields
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Fields\Administrator\WebService;

use Joomla\CMS\WebService\Definition\CustomField\CustomFieldProviderInterface;
use Joomla\Component\Fields\Administrator\Helper\FieldsHelper;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Names the custom fields of the site for the web services.
 *
 * @since  __DEPLOY_VERSION__
 */
final class CustomFieldProvider implements CustomFieldProviderInterface
{
    /**
     * The names that were asked for in this request, by context. A list of records asks for them once a record.
     *
     * @var    array<string, list<string>>
     * @since  __DEPLOY_VERSION__
     */
    private array $names = [];

    /**
     * Returns the names of the fields of a context the current user can see.
     *
     * @param string $context The context, such as com_content.article
     *
     * @return list<string>
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getFieldNames(string $context): array
    {
        if (isset($this->names[$context])) {
            return $this->names[$context];
        }

        try {
            $fields = FieldsHelper::getFields($context);
        } catch (\Throwable) {
            // Without its fields a resource is still reported, only without their values
            return [];
        }

        $names = [];

        foreach ($fields as $field) {
            if (($field->name ?? '') !== '') {
                $names[] = (string) $field->name;
            }
        }

        return $this->names[$context] = $names;
    }
}
