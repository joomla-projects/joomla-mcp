<?php

/**
 * @package     Joomla.API
 * @subpackage  com_messages
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Messages\Api\Definition\ListQuery;

use Joomla\CMS\WebService\Definition\Attribute\Property\Description;
use Joomla\CMS\WebService\Definition\Attribute\Property\Example;
use Joomla\CMS\WebService\Definition\ListQuery\BaseListQuery;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * The ordering of the message list.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Messages extends BaseListQuery
{
    #[Description('The field the result set is ordered by. Accepts: date_time, message_id, subject, state, user_id_from, user_id_to or priority.')]
    #[Example('subject')]
    public ?string $ordering = 'date_time';

    #[Description('The ordering direction. Accepts: asc, desc.')]
    public ?string $direction = 'asc';
}
