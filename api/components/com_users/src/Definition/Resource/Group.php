<?php

/**
 * @package     Joomla.API
 * @subpackage  com_users
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Users\Api\Definition\Resource;

use Joomla\CMS\WebService\Definition\Attribute\Property\Description;
use Joomla\CMS\WebService\Definition\Attribute\Property\Guarded;
use Joomla\CMS\WebService\Definition\Attribute\Property\Required;
use Joomla\CMS\WebService\Definition\Resource\BaseResource;
use Joomla\CMS\WebService\Operation\OperationType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A user group as the web services return and accept it.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Group extends BaseResource
{
    #[Guarded]
    public int $id;

    #[Description('The identifier of the parent group, whose permissions this group inherits. Use 1 for a group below Public.')]
    public int $parent_id = 1;

    #[Description('The left boundary of the group in the nested set. Groups are ordered by this value.')]
    #[Guarded]
    public int $lft;

    #[Description('The right boundary of the group in the nested set.')]
    #[Guarded]
    public int $rgt;

    #[Required([OperationType::CREATE])]
    public string $title;
}
