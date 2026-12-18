<?php

/**
 * @package     Joomla.API
 * @subpackage  com_modules
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Modules\Api\Definition\Resource;

use Joomla\CMS\WebService\Definition\Attribute\Property\Description;
use Joomla\CMS\WebService\Definition\Attribute\Property\Example;
use Joomla\CMS\WebService\Definition\Attribute\Property\Guarded;
use Joomla\CMS\WebService\Definition\Attribute\Property\Hidden;
use Joomla\CMS\WebService\Definition\Attribute\Property\Items;
use Joomla\CMS\WebService\Definition\Attribute\Property\Required;
use Joomla\CMS\WebService\Definition\Resource\BaseResource;
use Joomla\CMS\WebService\Operation\OperationType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A module as the API reports and accepts it.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Module extends BaseResource
{
    #[Guarded]
    public int $id;

    #[Required([OperationType::CREATE])]
    #[Example('Latest news')]
    public string $title;

    #[Description('The technical name of the module type. It cannot be changed afterwards.')]
    #[Required([OperationType::CREATE])]
    #[Example('mod_custom')]
    public string $module;

    #[Description('The template position the module is shown in.')]
    #[Example('sidebar-right')]
    public string $position = '';

    #[Description('The state of the module: 1 published, 0 unpublished or -2 trashed.')]
    #[Example(1)]
    public int $published = 1;

    #[Description('The identifier of the view access level.')]
    public int $access = 1;

    #[Description('The position of the module among the modules of its template position.')]
    public int $ordering = 0;

    #[Description('The language code of the module, or * for all languages.')]
    public string $language = '*';

    public string $note = '';

    public ?\DateTimeImmutable $publish_up = null;

    public ?\DateTimeImmutable $publish_down = null;

    #[Description('The identifier of the user who has the record checked out. Null when it is not checked out.')]
    #[Guarded]
    public ?int $checked_out = null;

    #[Guarded]
    public ?\DateTimeImmutable $checked_out_time = null;

    // The following are reported for a single module only.
    #[Description('The text of the module, as HTML. Only modules of the type mod_custom show it.')]
    #[Hidden([OperationType::LIST])]
    public string $content = '';

    #[Description('Whether the title is shown: 1 yes, 0 no.')]
    #[Hidden([OperationType::LIST])]
    public int $showtitle = 1;

    #[Description(
        'The options of the module. Which ones apply depends on the type. An update has to carry the complete'
        . ' options as the module reports them: they replace the stored ones, and an update without them is rejected.'
        . ' A new module only keeps the options every module has, such as style or module_tag; set the others with an'
        . ' update.'
    )]
    #[Required([OperationType::UPDATE])]
    #[Hidden([OperationType::LIST])]
    public array|object $params = [];

    #[Description('The pages the module is shown on: 0 all, - none, 1 only the menu items in assigned, -1 all but those.')]
    #[Hidden([OperationType::LIST])]
    public int $assignment = 0;

    #[Description('The identifiers of the menu items the assignment refers to.')]
    #[Hidden([OperationType::LIST])]
    #[Items('integer')]
    public array $assigned = [];

    #[Description('The application the module belongs to: 0 site, 1 administrator. It follows from the client_id argument of the tool.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public int $client_id;

    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public int $asset_id;

    #[Description('The manifest of the module type.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public array|object $xml = [];

    // The list joins these in for display. A single module does not report them.
    #[Description('Whether the module type is enabled: 1 yes, 0 no.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?int $enabled = null;

    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $language_title = null;

    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $language_image = null;

    #[Description('The name of the user who has the module checked out.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $editor = null;

    #[Description('The title of the view access level.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $access_level = null;

    #[Description('A summary of the pages the module is shown on.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $pages = null;

    #[Description('The name of the module type.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $name = null;
}
