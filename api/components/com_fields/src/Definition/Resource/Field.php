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
use Joomla\CMS\WebService\Definition\Attribute\Property\Items;
use Joomla\CMS\WebService\Definition\Attribute\Property\Optional;
use Joomla\CMS\WebService\Definition\Attribute\Property\Required;
use Joomla\CMS\WebService\Definition\Resource\BaseResource;
use Joomla\CMS\WebService\Operation\OperationType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A custom field as the web services return and accept it.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Field extends BaseResource
{
    #[Guarded]
    public int $id;

    #[Description('The Joomla content type of this item. The web services do not fill it for fields.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public ?string $typeAlias = null;

    #[Description('The identifier of the access control asset of this field.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public int $asset_id;

    #[Description('The kind of item the field belongs to, such as com_content.article. It is the context the tool is called with.')]
    // Until joomla/joomla-cms#49087 is merged a new record needs the context in its data, the route alone is not
    // enough. Then guard the property for every operation again and drop the requirement.
    #[Guarded([OperationType::UPDATE])]
    #[Required([OperationType::CREATE])]
    public string $context;

    #[Description('The identifier of the field group the field is shown in. Use 0 for no group.')]
    public int $group_id = 0;

    #[Description('The title shown in the administrator interface.')]
    #[Required([OperationType::CREATE])]
    public string $title;

    #[Description('The unique name the value is stored and addressed under. Left empty, Joomla derives it from the title.')]
    public string $name = '';

    #[Description('The label shown next to the field.')]
    public string $label = '';

    #[Description('The value a new item starts with.')]
    public string $default_value = '';

    #[Description('The field type, such as text, textarea, calendar, list or media. It cannot be changed once values exist.')]
    #[Example('text')]
    public string $type = 'text';

    #[Description('An internal note shown only in the administrator interface.')]
    public string $note = '';

    #[Description('The help text shown with the field.')]
    public string $description = '';

    #[Description('The publication state: 1 published, 0 unpublished, 2 archived or -2 trashed.')]
    #[Example(1)]
    public int $state = 1;

    #[Description('Whether a value must be entered: 1 required, 0 optional.')]
    public int $required = 0;

    #[Description('The identifier of the user who has the field checked out for editing, if any.')]
    #[Guarded]
    public ?int $checked_out = null;

    #[Description('When the field was checked out for editing, if it is.')]
    #[Guarded]
    public ?string $checked_out_time = null;

    #[Description('The position of the field among the fields of its context.')]
    public int $ordering = 0;

    #[Description(
        'Display options shared by all field types, such as hint, class or showlabel. On create name at least one of'
        . ' them, such as hint with an empty text.'
    )]
    // Until joomla/joomla-cms#49088 is merged a new field cannot be stored without options. Then make them
    // optional on create again and drop the second sentence of the description.
    #[Required([OperationType::CREATE])]
    public object $params;

    #[Description('Options specific to the field type, such as maxlength for text or the options of a list.')]
    #[Optional([OperationType::CREATE])]
    public object $fieldparams;

    #[Description('The language code. Use * for all languages.')]
    #[Example('*')]
    public string $language = '*';

    #[Guarded]
    public string $created_time;

    #[Description('The identifier of the user who created the field.')]
    #[Guarded]
    public int $created_user_id;

    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public string $modified_time;

    #[Description('The identifier of the user who last changed the field.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public int $modified_by;

    #[Description('The identifier of the view access level that is allowed to see this field.')]
    public int $access = 1;

    #[Description('The identifiers of the categories the field is limited to. Use 0 alone for all categories.')]
    #[Items('integer')]
    #[Hidden([OperationType::LIST])]
    public array $assigned_cat_ids = [];

    #[Description('The title of the content language, when the field is limited to one.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $language_title = null;

    #[Description('The image code of the content language, when the field is limited to one.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $language_image = null;

    #[Description('The name of the user who has the field checked out for editing, if any.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $editor = null;

    #[Description('The title of the view access level.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $access_level = null;

    #[Description('The name of the user who created the field.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $author_name = null;

    #[Description('The title of the field group, when the field is in one.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $group_title = null;

    #[Description('The identifier of the view access level of the field group, when the field is in one.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?int $group_access = null;

    #[Description('The publication state of the field group, when the field is in one.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?int $group_state = null;

    #[Description('The internal note of the field group, when the field is in one.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $group_note = null;
}
