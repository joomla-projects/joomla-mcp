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
use Joomla\CMS\WebService\Definition\Attribute\Property\Items;
use Joomla\CMS\WebService\Definition\Attribute\Property\Required;
use Joomla\CMS\WebService\Definition\Resource\BaseResource;
use Joomla\CMS\WebService\Operation\OperationType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A view access level as the web services return and accept it.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Level extends BaseResource
{
    #[Guarded]
    public int $id;

    #[Required([OperationType::CREATE])]
    public string $title;

    #[Description(
        'The identifiers of the user groups that have this access level. A single level reports them as a list, the '
        . 'list of levels as a JSON encoded string.'
    )]
    #[Items('integer')]
    public array|string $rules = [];
}
