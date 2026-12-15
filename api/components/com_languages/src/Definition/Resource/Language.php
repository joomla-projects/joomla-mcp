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
 * A content language as the API reports and accepts it: a language content can be written in, as opposed to an installed language pack.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Language extends BaseResource
{
    #[Guarded]
    public int $id;

    #[Description('The language tag, such as en-GB. It has to be unique.')]
    #[Required([OperationType::CREATE])]
    #[Example('de-DE')]
    public string $lang_code;

    #[Description('The name of the language in English.')]
    #[Required([OperationType::CREATE])]
    #[Example('German (Germany)')]
    public string $title;

    #[Description('The name of the language in the language itself.')]
    #[Required([OperationType::CREATE])]
    #[Example('Deutsch (Deutschland)')]
    public string $title_native;

    #[Description('The segment of the language in addresses. It has to be unique.')]
    #[Required([OperationType::CREATE])]
    #[Example('de')]
    public string $sef;

    #[Description('The name of the flag image, without extension. It has to be unique unless it is empty.')]
    #[Example('de_de')]
    public string $image = '';

    public string $description = '';

    #[Description('The meta keywords of pages in this language.')]
    public ?string $metakey = '';

    #[Description('The meta description of pages in this language.')]
    public string $metadesc = '';

    #[Description('The name of the site in this language. Empty uses the name from the global configuration.')]
    public string $sitename = '';

    #[Description('The state of the language: 1 published, 0 unpublished or -2 trashed.')]
    #[Example(1)]
    public int $published = 1;

    #[Description('The identifier of the view access level.')]
    public int $access = 1;

    #[Description('The position of the language in lists.')]
    public int $ordering = 0;

    #[Guarded]
    public int $asset_id;

    // The list joins these in for display. A single language does not report them.
    #[Description('Whether a default page exists for the language: 1 yes, null when there is none.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?int $home = null;

    #[Description('The title of the view access level.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $access_level = null;
}
