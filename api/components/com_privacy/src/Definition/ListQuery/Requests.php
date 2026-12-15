<?php

/**
 * @package     Joomla.API
 * @subpackage  com_privacy
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Privacy\Api\Definition\ListQuery;

use Joomla\CMS\WebService\Definition\Attribute\Property\Description;
use Joomla\CMS\WebService\Definition\Attribute\Property\Example;
use Joomla\CMS\WebService\Definition\ListQuery\BaseListQuery;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * The ordering of the privacy request list.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Requests extends BaseListQuery
{
    #[Description('The field the result set is ordered by. Accepts: id, email, requested_at, request_type or status.')]
    #[Example('requested_at')]
    public ?string $ordering = 'id';

    #[Description('The ordering direction. Accepts: asc, desc.')]
    public ?string $direction = 'desc';
}
