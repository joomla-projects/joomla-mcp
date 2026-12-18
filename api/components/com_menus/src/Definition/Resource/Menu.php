<?php

/**
 * @package     Joomla.API
 * @subpackage  com_menus
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Menus\Api\Definition\Resource;

use Joomla\CMS\WebService\Definition\Attribute\Property\Description;
use Joomla\CMS\WebService\Definition\Attribute\Property\Example;
use Joomla\CMS\WebService\Definition\Attribute\Property\Guarded;
use Joomla\CMS\WebService\Definition\Attribute\Property\Required;
use Joomla\CMS\WebService\Definition\Resource\BaseResource;
use Joomla\CMS\WebService\Operation\OperationType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A menu as the API reports and accepts it. A menu holds menu items; the items are a resource of their own.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Menu extends BaseResource
{
    #[Guarded]
    public int $id;

    #[Description('The unique technical name of the menu, at most 24 characters. Menu items refer to their menu by it.')]
    #[Required([OperationType::CREATE])]
    #[Example('footer-menu')]
    public string $menutype;

    #[Required([OperationType::CREATE])]
    #[Example('Footer menu')]
    public string $title;

    public string $description = '';

    #[Description('The application the menu belongs to: 0 site, 1 administrator. It follows from the client_id argument of the tool.')]
    #[Guarded]
    public int $client_id;
}
