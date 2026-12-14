<?php

/**
 * @package     Joomla.API
 * @subpackage  com_tags
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Tags\Api\Definition\Resource;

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
 * A tag as the web services return and accept it.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Tag extends BaseResource
{
    #[Guarded]
    public int $id;

    #[Description('The Joomla content type of this item, always com_tags.tag.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public string $typeAlias;

    #[Required([OperationType::CREATE])]
    public string $title;

    #[Description('The alias used as part of the URL. Left empty, Joomla derives it from the title.')]
    public string $alias = '';

    #[Description('An internal note shown only in the administrator interface.')]
    public string $note = '';

    #[Description('The description of the tag, as HTML.')]
    public string $description = '';

    #[Description('The publication state: 1 published, 0 unpublished, 2 archived or -2 trashed.')]
    #[Example(1)]
    public int $published = 1;

    #[Description('The identifier of the view access level that is allowed to see this tag.')]
    public int $access = 1;

    #[Description('The identifier of the parent tag. Use 1 for a tag at the top level.')]
    public int $parent_id = 1;

    #[Description('The language code. Use * for all languages.')]
    #[Example('*')]
    public string $language = '*';

    #[Description('The aliases of the tag and its parents, joined by slashes.')]
    #[Guarded]
    public string $path;

    #[Description('The depth of the tag in the tree. A tag at the top level has level 1.')]
    #[Guarded]
    public int $level;

    #[Description('The left boundary of the tag in the nested set. Tags are ordered by this value.')]
    #[Guarded]
    public int $lft;

    #[Description('The right boundary of the tag in the nested set.')]
    #[Guarded]
    public int $rgt;

    #[Description('The identifier of the user who has the tag checked out. Null when it is not checked out.')]
    #[Guarded]
    public ?int $checked_out = null;

    #[Guarded]
    public ?\DateTimeImmutable $checked_out_time = null;

    #[Description('The creating user identifier. A value of 0 uses the current user.')]
    public int $created_user_id = 0;

    // The list selects a subset of the columns, so the following are reported for a single tag only.
    #[Description('The meta description conveyed in the description meta tag.')]
    #[Hidden([OperationType::LIST])]
    public string $metadesc = '';

    #[Description('The meta keywords, as a comma separated list.')]
    #[Hidden([OperationType::LIST])]
    public string $metakey = '';

    #[Description('A display name shown instead of the author name.')]
    #[Hidden([OperationType::LIST])]
    public string $created_by_alias = '';

    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public \DateTimeImmutable $created_time;

    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public int $modified_user_id;

    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public \DateTimeImmutable $modified_time;

    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public int $hits;

    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public int $version;

    #[Description('When the tag starts being published. Null publishes it immediately.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public ?\DateTimeImmutable $publish_up = null;

    #[Description('When the tag stops being published. Null never expires it.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public ?\DateTimeImmutable $publish_down = null;

    #[Description('The display options of the tag.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public object $params;

    #[Description('The metadata of the tag, such as author and robots.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public object $metadata;

    #[Description('The intro and full images of the tag.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public object $images;

    #[Description('The links attached to the tag.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public object $urls;

    // The list joins these in for display. A single tag does not report them, and they cannot be written.
    #[Description('The title of the content language. Null when the tag is assigned to all languages.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $language_title = null;

    #[Description('The image code of the content language. Null when the tag is assigned to all languages.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $language_image = null;

    #[Description('The name of the user who has the tag checked out. Null when it is not checked out.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $editor = null;

    #[Description('The name of the user who created the tag.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $author_name = null;

    #[Description('The title of the view access level.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $access_title = null;
}
