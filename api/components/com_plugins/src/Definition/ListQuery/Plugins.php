<?php

/**
 * @package     Joomla.API
 * @subpackage  com_plugins
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Plugins\Api\Definition\ListQuery;

use Joomla\CMS\WebService\Definition\Attribute\Property\Description;
use Joomla\CMS\WebService\Definition\Attribute\Property\Example;
use Joomla\CMS\WebService\Definition\ListQuery\BaseListQuery;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * The filters and the ordering of the plugin list.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Plugins extends BaseListQuery
{
    #[Description('Free text matched against the name. "id:5" matches one identifier instead.')]
    #[Example('cache')]
    public ?string $search = null;

    #[Description('Only plugins of this group, such as content or system.')]
    #[Example('system')]
    public ?string $type = null;

    #[Description('Only plugins with this technical name.')]
    public ?string $element = null;

    #[Description('Only plugins in this status: 1 enabled, 0 disabled.')]
    public ?int $status = null;

    #[Description('The field the result set is ordered by. Accepts: folder, name, element, enabled, access, ordering or extension_id.')]
    #[Example('name')]
    public ?string $ordering = 'folder';

    #[Description('The ordering direction. Accepts: asc, desc.')]
    public ?string $direction = 'asc';
}
