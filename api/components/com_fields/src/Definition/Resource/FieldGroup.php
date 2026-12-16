<?php

/**
 * @package     Joomla.API
 * @subpackage  com_fields
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Fields\Api\Definition\Resource;

use Joomla\CMS\WebService\Definition\Attribute\Property\Description;
use Joomla\CMS\WebService\Definition\Attribute\Property\Example;
use Joomla\CMS\WebService\Definition\Attribute\Property\Guarded;
use Joomla\CMS\WebService\Definition\Attribute\Property\Hidden;
use Joomla\CMS\WebService\Definition\Attribute\Property\Optional;
use Joomla\CMS\WebService\Definition\Attribute\Property\Required;
use Joomla\CMS\WebService\Definition\Resource\BaseResource;
use Joomla\CMS\WebService\Operation\OperationType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A group of custom fields as the web services return and accept it.
 *
 * @since  __DEPLOY_VERSION__
 */
final class FieldGroup extends BaseResource
{
    #[Guarded]
    public int $id;

    #[Description('The Joomla content type of this item. The web services do not fill it for field groups.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public ?string $typeAlias = null;

    #[Description('The identifier of the access control asset of this field group.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public int $asset_id;

    #[Description('The kind of item the group belongs to, such as com_content.article. It is the context the tool is called with.')]
    // Until joomla/joomla-cms#49087 is merged a new record needs the context in its data, the route alone is not
    // enough. Then guard the property for every operation again and drop the requirement.
    #[Guarded([OperationType::UPDATE])]
    #[Required([OperationType::CREATE])]
    public string $context;

    #[Description('The title shown as the heading of the group.')]
    #[Required([OperationType::CREATE])]
    public string $title;

    #[Description('An internal note shown only in the administrator interface.')]
    public string $note = '';

    #[Description('The description of the group.')]
    public string $description = '';

    #[Description('The publication state: 1 published, 0 unpublished, 2 archived or -2 trashed.')]
    #[Example(1)]
    public int $state = 1;

    #[Description('The identifier of the user who has the group checked out for editing, if any.')]
    #[Guarded]
    public ?int $checked_out = null;

    #[Description('When the group was checked out for editing, if it is.')]
    #[Guarded]
    public ?string $checked_out_time = null;

    #[Description('The position of the group among the groups of its context.')]
    public int $ordering = 0;

    #[Description('Display options of the group, such as display_readonly.')]
    #[Optional([OperationType::CREATE])]
    public object $params;

    #[Description('The language code. Use * for all languages.')]
    #[Example('*')]
    public string $language = '*';

    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public string $created;

    #[Description('The identifier of the user who created the group.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public int $created_by;

    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public string $modified;

    #[Description('The identifier of the user who last changed the group.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public int $modified_by;

    #[Description('The identifier of the view access level that is allowed to see this group.')]
    public int $access = 1;

    #[Description('The title of the content language, when the group is limited to one.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $language_title = null;

    #[Description('The image code of the content language, when the group is limited to one.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $language_image = null;

    #[Description('The name of the user who has the group checked out for editing, if any.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $editor = null;

    #[Description('The title of the view access level.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $access_level = null;

    #[Description('The name of the user who created the group.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $author_name = null;
}
