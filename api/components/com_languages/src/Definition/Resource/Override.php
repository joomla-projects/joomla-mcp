<?php

/**
 * @package     Joomla.API
 * @subpackage  com_languages
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Languages\Api\Definition\Resource;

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
 * A language override as the web services return and accept it: a text that replaces the one a language file has
 * for a constant.
 *
 * The web services name the two values differently on the way in and on the way out.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Override extends BaseResource
{
    #[Description('The language constant the override replaces the text of, such as JLOGIN.')]
    #[Guarded]
    public string $id;

    #[Description('The text shown instead of the one of the language file.')]
    #[Guarded]
    public string $value;

    #[Description(
        'The language constant to override, in capital letters, digits and underscores. On update it renames the'
        . ' override; leave it out to keep the constant.'
    )]
    #[Example('JLOGIN')]
    #[Required([OperationType::CREATE])]
    #[Hidden([OperationType::READ, OperationType::LIST])]
    public string $key;

    #[Description('The text to show instead of the one of the language file.')]
    #[Required([OperationType::CREATE])]
    #[Hidden([OperationType::READ, OperationType::LIST])]
    public string $override;
}
