<?php

/**
 * @package     Joomla.API
 * @subpackage  com_menus
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Menus\Api\Definition\ListQuery;

use Joomla\CMS\WebService\Definition\Attribute\Property\Description;
use Joomla\CMS\WebService\Definition\Attribute\Property\Example;
use Joomla\CMS\WebService\Definition\ListQuery\BaseListQuery;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * The filter and the ordering of the menu item list.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Items extends BaseListQuery
{
    #[Description('Only items of the menu with this technical name.')]
    #[Example('mainmenu')]
    public ?string $menutype = null;

    #[Description(
        'The field the result set is ordered by. Accepts: lft, title, alias, published, access, language, level,'
        . ' path, home, menutype or id.'
    )]
    #[Example('title')]
    public ?string $ordering = 'lft';

    #[Description('The ordering direction. Accepts: asc, desc.')]
    public ?string $direction = 'asc';
}
