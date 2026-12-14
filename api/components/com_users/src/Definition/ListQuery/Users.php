<?php

/**
 * @package     Joomla.API
 * @subpackage  com_users
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Users\Api\Definition\ListQuery;

use Joomla\CMS\WebService\Definition\Attribute\Property\Description;
use Joomla\CMS\WebService\Definition\Attribute\Property\Example;
use Joomla\CMS\WebService\Definition\ListQuery\BaseListQuery;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * The filters the users list of the web services reads.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Users extends BaseListQuery
{
    #[Description('Free text matched against the name, username and email. "id:5" matches one identifier instead.')]
    #[Example('jane')]
    public ?string $search = null;

    #[Description('Only users in this state: 0 enabled, 1 blocked.')]
    public ?int $state = null;

    #[Description('Only users by activation: 0 activated, 1 not yet activated.')]
    public ?int $active = null;

    #[Description('Only users who belong to the user group with this identifier.')]
    #[Example(2)]
    public ?int $groupid = null;

    #[Description('Only users registered at or after this time, as an RFC 3339 date and time.')]
    #[Example('2026-01-01T00:00:00+00:00')]
    public ?string $registrationDateStart = null;

    #[Description('Only users registered at or before this time, as an RFC 3339 date and time. Defaults to now when a start is given.')]
    public ?string $registrationDateEnd = null;

    #[Description('Only users who last signed in at or after this time, as an RFC 3339 date and time.')]
    public ?string $lastVisitDateStart = null;

    #[Description('Only users who last signed in at or before this time, as an RFC 3339 date and time. Defaults to now when a start is given.')]
    public ?string $lastVisitDateEnd = null;

    #[Description(
        'The field the result set is ordered by. Accepts: id, name, username, email, block, sendEmail, registerDate '
        . 'or lastvisitDate.'
    )]
    #[Example('username')]
    public ?string $ordering = 'name';

    #[Description('The ordering direction. Accepts: asc, desc.')]
    public ?string $direction = 'asc';
}
