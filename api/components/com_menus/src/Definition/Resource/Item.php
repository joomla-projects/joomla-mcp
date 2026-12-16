<?php

/**
 * @package     Joomla.API
 * @subpackage  com_menus
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Menus\Api\Definition\Resource;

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
 * A menu item as the API reports and accepts it.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Item extends BaseResource
{
    #[Guarded]
    public int $id;

    #[Required([OperationType::CREATE])]
    #[Example('About us')]
    public string $title;

    #[Description('The technical name of the menu the item belongs to.')]
    #[Required([OperationType::CREATE])]
    #[Example('mainmenu')]
    public string $menutype;

    #[Description(
        'The kind of item: component for a page of a component, url for a free address, alias for a pointer to'
        . ' another item, separator or heading. An update has to name the type again, also when it does not change.'
    )]
    #[Required([OperationType::CREATE, OperationType::UPDATE])]
    #[Example('component')]
    public string $type;

    #[Description('The address the item leads to. For a component this is the internal address of the page, without the identifier of the item.')]
    #[Example('index.php?option=com_content&view=article&id=1')]
    public string $link = '';

    #[Description('The segment of the item in the address. Derived from the title when left empty.')]
    public string $alias = '';

    public string $note = '';

    #[Description('The identifier of the parent item. 1 is the root, which puts the item on the first level.')]
    public int $parent_id = 1;

    #[Description('The state of the item: 1 published, 0 unpublished or -2 trashed.')]
    #[Example(1)]
    public int $published = 1;

    #[Description('The identifier of the view access level.')]
    public int $access = 1;

    #[Description('The language code of the item, or * for all languages.')]
    public string $language = '*';

    #[Description('Whether the item is the default page of its language: 1 yes, 0 no.')]
    public int $home = 0;

    #[Description('How the link opens: 0 in the same window, 1 in a new window with navigation, 2 in a new window without.')]
    public int $browserNav = 0;

    #[Description('The identifier of the extension the item belongs to. Set from the link for an item of the type component.')]
    public ?int $component_id = null;

    #[Description('The identifier of the template style of the page. 0 uses the default style.')]
    public int $template_style_id = 0;

    #[Description('The image shown with the item.')]
    public string $img = '';

    #[Description(
        'The options of the item. Which ones apply depends on the type and the page. An update that names options'
        . ' replaces all of them, so send the complete set as the item reports it.'
    )]
    public array|object $params = [];

    public ?\DateTimeImmutable $publish_up = null;

    public ?\DateTimeImmutable $publish_down = null;

    #[Description('The aliases of the item and its parents, joined by slashes.')]
    #[Guarded]
    public string $path;

    #[Description('The depth of the item in its menu, starting at 1.')]
    #[Guarded]
    public int $level;

    #[Guarded]
    public int $lft;

    #[Guarded]
    public int $rgt;

    #[Description('The application the item belongs to: 0 site, 1 administrator. It follows from the client_id argument of the tool.')]
    #[Guarded]
    public int $client_id;

    #[Description('The identifier of the user who has the record checked out. Null when it is not checked out.')]
    #[Guarded]
    public ?int $checked_out = null;

    #[Guarded]
    public ?\DateTimeImmutable $checked_out_time = null;

    // The following are reported for a single item only.
    #[Description('The query of the link, split into its parts.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public array|object $request = [];

    #[Description('The identifier of the item this one is ordered after.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public ?int $menuordering = null;

    // The list joins these in for display. A single item does not report them.
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $language_title = null;

    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $language_image = null;

    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $language_sef = null;

    #[Description('The name of the user who has the item checked out.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $editor = null;

    #[Description('The technical name of the component the item belongs to.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $componentname = null;

    #[Description('The title of the view access level.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $access_level = null;

    #[Description('The identifier of the menu.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?int $menutype_id = null;

    #[Description('The title of the menu.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $menutype_title = null;

    #[Description('Whether the component of the item is enabled: 1 yes, 0 no.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?int $enabled = null;

    #[Description('The name of the component of the item.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $name = null;
}
