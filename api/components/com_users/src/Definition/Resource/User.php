<?php

/**
 * @package     Joomla.API
 * @subpackage  com_users
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Users\Api\Definition\Resource;

use Joomla\CMS\WebService\Definition\Attribute\Property\CustomFields;
use Joomla\CMS\WebService\Definition\Attribute\Property\Description;
use Joomla\CMS\WebService\Definition\Attribute\Property\Example;
use Joomla\CMS\WebService\Definition\Attribute\Property\Guarded;
use Joomla\CMS\WebService\Definition\Attribute\Property\Hidden;
use Joomla\CMS\WebService\Definition\Attribute\Property\Items;
use Joomla\CMS\WebService\Definition\Attribute\Property\Optional;
use Joomla\CMS\WebService\Definition\Attribute\Property\Required;
use Joomla\CMS\WebService\Definition\Resource\BaseResource;
use Joomla\CMS\WebService\Operation\OperationType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A user account as the web services return and accept it.
 *
 * @since  __DEPLOY_VERSION__
 */
final class User extends BaseResource
{
    #[Guarded]
    public int $id;

    #[Description('The full name shown for the user.')]
    #[Required([OperationType::CREATE])]
    public string $name;

    #[Description('The unique name the user signs in with.')]
    #[Required([OperationType::CREATE])]
    public string $username;

    #[Description('The unique email address of the user.')]
    #[Example('jane@example.org')]
    #[Required([OperationType::CREATE])]
    public string $email;

    #[Description('The new password in plain text. It is stored hashed and never returned. An update has to repeat it in password2.')]
    #[Hidden([OperationType::READ, OperationType::LIST])]
    public string $password = '';

    // The web services repeat the password themselves when a user is created, but not when one is updated. The
    // property goes once joomla/joomla-cms#49134 is in the project.
    #[Description('The new password once more. An update that names password is refused without it.')]
    #[Hidden([OperationType::READ, OperationType::LIST, OperationType::CREATE])]
    public string $password2 = '';

    #[Description(
        'The personal settings of the user, such as editor, timezone, language and admin_language. An update changes'
        . ' the settings it names and keeps the others. They are stored but not reported.'
    )]
    #[Optional([OperationType::CREATE])]
    #[Hidden([OperationType::READ, OperationType::LIST])]
    public object $params;

    #[Description(
        'The user groups the user belongs to. Writing takes a list of group identifiers and replaces the current '
        . 'ones; reading returns an object keyed by group identifier.'
    )]
    #[Items('integer', [OperationType::CREATE, OperationType::UPDATE])]
    #[Required([OperationType::CREATE])]
    #[Hidden([OperationType::LIST])]
    public array|object $groups = [];

    #[Description('Whether the user is blocked from signing in: 1 blocked, 0 enabled.')]
    public int $block = 0;

    #[Description('Whether the user receives system emails: 1 yes, 0 no.')]
    public int $sendEmail = 0;

    #[Description('When the account was registered.')]
    #[Guarded]
    public string $registerDate;

    #[Description('When the user last signed in. Null if the user never has.')]
    #[Guarded]
    public ?string $lastvisitDate = null;

    #[Description('When the password was last reset. Null if it never was.')]
    #[Guarded]
    public ?string $lastResetTime = null;

    #[Description('The number of password resets since the last reset time.')]
    #[Guarded]
    public int $resetCount = 0;

    #[Description('The number of user groups the user belongs to.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public int $group_count = 0;

    #[Description('The titles of the user groups the user belongs to, one per line.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $group_names = null;

    #[Description(
        'The values of the custom fields of the user, by the name of the field. The tool that lists the fields names'
        . ' them with their types for the context com_users.user. An update changes the fields it names and keeps'
        . ' the others. Values are reported as the fields store them, which may differ from what is written: a list'
        . ' reports the chosen options with their labels.'
    )]
    #[CustomFields('com_users.user')]
    public array $com_fields = [];
}
