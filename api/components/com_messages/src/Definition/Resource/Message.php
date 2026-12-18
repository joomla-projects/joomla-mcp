<?php

/**
 * @package     Joomla.API
 * @subpackage  com_messages
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Messages\Api\Definition\Resource;

use Joomla\CMS\WebService\Definition\Attribute\Property\Description;
use Joomla\CMS\WebService\Definition\Attribute\Property\Guarded;
use Joomla\CMS\WebService\Definition\Attribute\Property\Required;
use Joomla\CMS\WebService\Definition\Resource\BaseResource;
use Joomla\CMS\WebService\Operation\OperationType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A private message between users of the administrator interface, as the API reports and accepts it.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Message extends BaseResource
{
    #[Guarded]
    public int $id;

    #[Description('The identifier of the user the message is sent to.')]
    #[Required([OperationType::CREATE])]
    public int $user_id_to;

    #[Required([OperationType::CREATE])]
    public string $subject;

    #[Description('The text of the message, as HTML.')]
    #[Required([OperationType::CREATE])]
    public string $message;

    #[Description('The priority of the message.')]
    public int $priority = 0;

    #[Description('The state of the message: 0 unread, 1 read or -2 trashed.')]
    public int $state = 0;

    #[Description('The identifier of the user who sent the message. A new message is sent by the current user.')]
    #[Guarded]
    public int $user_id_from;

    #[Description('The name of the user who sent the message.')]
    #[Guarded]
    public ?string $user_from = null;

    #[Description('When the message was sent.')]
    #[Guarded]
    public \DateTimeImmutable $date_time;
}
