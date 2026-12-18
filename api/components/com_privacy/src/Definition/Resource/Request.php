<?php

/**
 * @package     Joomla.API
 * @subpackage  com_privacy
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Privacy\Api\Definition\Resource;

use Joomla\CMS\WebService\Definition\Attribute\Property\Description;
use Joomla\CMS\WebService\Definition\Attribute\Property\Example;
use Joomla\CMS\WebService\Definition\Attribute\Property\Guarded;
use Joomla\CMS\WebService\Definition\Attribute\Property\Hidden;
use Joomla\CMS\WebService\Definition\Attribute\Property\Required;
use Joomla\CMS\WebService\Definition\Resource\BaseResource;
use Joomla\CMS\WebService\Operation\OperationType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A request of a person about their personal data, as the API reports and accepts it.
 *
 * A request created through the API stays pending: the API sends no confirmation mail to the person.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Request extends BaseResource
{
    #[Guarded]
    public int $id;

    #[Description(
        'The email address of the person the request is about. It cannot be the address of the current user, and'
        . ' only one open request of each type per address is accepted.'
    )]
    #[Required([OperationType::CREATE])]
    #[Example('jane.doe@example.org')]
    public string $email;

    #[Description('What the person asks for: export for a copy of their data, remove for its deletion.')]
    #[Required([OperationType::CREATE])]
    #[Example('export')]
    public string $request_type;

    #[Description(
        'The state of the request: 0 pending, 1 confirmed, 2 completed or -1 invalid. A request created through the API'
        . ' stays pending, as the API sends no confirmation mail to the person.'
    )]
    #[Guarded]
    public int $status;

    #[Guarded]
    public \DateTimeImmutable $requested_at;

    // The following is reported for a single request only.
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public ?string $typeAlias = null;
}
