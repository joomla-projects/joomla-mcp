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
use Joomla\CMS\WebService\Definition\Attribute\Property\Guarded;
use Joomla\CMS\WebService\Definition\Resource\BaseResource;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A consent a user gave, such as to the privacy policy, as the API reports it. Consents cannot be changed.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Consent extends BaseResource
{
    #[Guarded]
    public int $id;

    #[Description('The identifier of the user who gave the consent.')]
    #[Guarded]
    public int $user_id;

    #[Description('The login name of that user.')]
    #[Guarded]
    public ?string $username = null;

    #[Description('What the consent was given to, as a language key.')]
    #[Guarded]
    public string $subject;

    #[Description('The details recorded with the consent, such as the address and the browser it was given from.')]
    #[Guarded]
    public string $body;

    #[Description('The state of the consent: 1 valid, 0 obsolete or -1 invalidated.')]
    #[Guarded]
    public int $state;

    #[Description('When the consent was given.')]
    #[Guarded]
    public \DateTimeImmutable $created;

    #[Description('Whether the user was reminded to renew the consent: 1 yes, 0 no.')]
    #[Guarded]
    public int $remind;

    #[Description('The token of the reminder that was sent, if any.')]
    #[Guarded]
    public string $token;
}
