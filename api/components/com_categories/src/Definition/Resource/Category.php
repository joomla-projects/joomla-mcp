<?php

/**
 * @package     Joomla.API
 * @subpackage  com_categories
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Categories\Api\Definition\Resource;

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
 * A category as the web services return and accept it.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Category extends BaseResource
{
    #[Guarded]
    public int $id;

    // The extension is the context every operation is called with, so it is reported but never part of the body.
    #[Description('The component the category belongs to, such as com_content.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public string $extension;

    #[Required([OperationType::CREATE])]
    public string $title;

    #[Description('The alias used as part of the URL. Left empty, Joomla derives it from the title.')]
    public string $alias = '';

    #[Description('An internal note shown only in the administrator interface.')]
    public string $note = '';

    #[Description('The description of the category, as HTML.')]
    public string $description = '';

    #[Description('The publication state: 1 published, 0 unpublished, 2 archived or -2 trashed.')]
    #[Example(1)]
    public int $published = 1;

    #[Description('The identifier of the view access level that is allowed to see this category.')]
    public int $access = 1;

    // The web services store the following four but do not report them, so they can be written only.
    #[Description('The meta description of the category. It is stored but not reported.')]
    #[Hidden([OperationType::READ, OperationType::LIST])]
    public string $metadesc = '';

    #[Description('The meta keywords of the category, as a comma separated list. They are stored but not reported.')]
    #[Hidden([OperationType::READ, OperationType::LIST])]
    public string $metakey = '';

    #[Description('The metadata of the category. It is stored but not reported. An update that names it sets all of its properties: those it leaves out become empty.')]
    #[Optional([OperationType::CREATE])]
    #[Hidden([OperationType::READ, OperationType::LIST])]
    public CategoryMetadata $metadata;

    // The sentence on updates goes once joomla/joomla-cms#49132 is in the project: until then a PATCH without
    // tags removes them.
    #[Description(
        'The tags of the category, as a list of tag identifiers. They are stored but not reported. Name them on every'
        . ' update: until the fault in the web services is fixed, an update without them removes all tags.'
    )]
    #[Items('integer')]
    #[Hidden([OperationType::READ, OperationType::LIST])]
    public array $tags = [];

    #[Description('The identifier of the parent category. Use 1 for a category at the top level.')]
    public int $parent_id = 1;

    #[Description('The language code. Use * for all languages.')]
    #[Example('*')]
    public string $language = '*';

    #[Description('The depth of the category in the tree. A category at the top level has level 1.')]
    #[Guarded]
    public int $level;

    #[Description('The left boundary of the category in the nested set. Categories are ordered by this value.')]
    #[Guarded]
    public int $lft;

    #[Description('The right boundary of the category in the nested set.')]
    #[Guarded]
    public int $rgt;

    #[Description('The identifier of the user who has the category checked out. Null when it is not checked out.')]
    #[Guarded]
    public ?int $checked_out = null;

    #[Guarded]
    public ?\DateTimeImmutable $checked_out_time = null;

    #[Description('The creating user identifier. A value of 0 uses the current user.')]
    public int $created_user_id = 0;

    // The list does not select the options, so only a single category reports them.
    #[Description('The display options of the category, such as category_layout, image and image_alt.')]
    #[Optional([OperationType::CREATE])]
    #[Hidden([OperationType::LIST])]
    public object $params;

    // The list joins these in for display. A single category does not report them, and they cannot be written.
    #[Description('The title of the content language. Null when the category is assigned to all languages.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $language_title = null;

    #[Description('The image code of the content language. Null when the category is assigned to all languages.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $language_image = null;

    #[Description('The name of the user who has the category checked out. Null when it is not checked out.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $editor = null;

    #[Description('The name of the user who created the category.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $author_name = null;

    #[Description('The title of the view access level.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $access_level = null;

    #[Description('The number of trashed items in the category.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public int $count_trashed = 0;

    #[Description('The number of unpublished items in the category.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public int $count_unpublished = 0;

    #[Description('The number of published items in the category.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public int $count_published = 0;

    #[Description('The number of archived items in the category.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public int $count_archived = 0;

    #[Description(
        'The values of the custom fields of the category, by the name of the field. Which fields exist depends on the'
        . ' extension: the tool that lists the fields names them for the context of the extension followed by'
        . ' .categories, such as com_content.categories. An update changes the fields it names and keeps the others.'
        . ' Values are reported as the fields store them, which may differ from what is written: a list reports the'
        . ' chosen options with their labels.'
    )]
    #[CustomFields('{extension}.categories')]
    public array $com_fields = [];
}
