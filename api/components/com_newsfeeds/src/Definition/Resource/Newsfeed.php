<?php

/**
 * @package     Joomla.API
 * @subpackage  com_newsfeeds
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Newsfeeds\Api\Definition\Resource;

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
 * A news feed as the API reports and accepts it.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Newsfeed extends BaseResource
{
    #[Guarded]
    public int $id;

    #[Description('The name of the news feed.')]
    #[Required([OperationType::CREATE])]
    public string $name;

    #[Description('The alias used as part of the URL. Left empty, Joomla derives it from the name.')]
    public string $alias = '';

    #[Description('The publication state: 1 published, 0 unpublished, 2 archived or -2 trashed.')]
    #[Example(1)]
    public int $published = 1;

    #[Description('The number of feed items to show.')]
    public int $numarticles = 5;

    #[Description('For how many seconds the feed is cached.')]
    public int $cache_time = 3600;

    #[Description('The identifier of the view access level that is allowed to see this news feed.')]
    public int $access = 1;

    #[Description('The position among the news feeds of the category.')]
    public int $ordering = 0;

    #[Description('The language code. Use * for all languages.')]
    #[Example('*')]
    public string $language = '*';

    #[Description('When the news feed starts being published. Null publishes it immediately.')]
    public ?\DateTimeImmutable $publish_up = null;

    #[Description('When the news feed stops being published. Null never expires it.')]
    public ?\DateTimeImmutable $publish_down = null;

    #[Description('The creating user identifier. A value of 0 uses the current user.')]
    public int $created_by = 0;

    #[Guarded]
    public int $modified_by;

    #[Description('The identifier of the user who has the news feed checked out. Null when it is not checked out.')]
    #[Guarded]
    public ?int $checked_out = null;

    #[Guarded]
    public ?\DateTimeImmutable $checked_out_time = null;

    #[Description('The category of the news feed, as a reference with type and id.')]
    #[Guarded]
    #[Hidden([OperationType::CREATE, OperationType::UPDATE])]
    public object $category;

    // The API takes the category on write but never reports its identifier as a field.
    #[Description('The identifier of the category, a category of the extension com_newsfeeds.')]
    #[Required([OperationType::CREATE])]
    #[Hidden([OperationType::LIST, OperationType::READ])]
    #[Example(5)]
    public int $catid;

    // The list selects a subset of the columns, so the following are reported for a single news feed only.
    #[Description('The address of the feed.')]
    #[Required([OperationType::CREATE])]
    #[Hidden([OperationType::LIST])]
    #[Example('https://www.example.org/feed.rss')]
    public string $link;

    #[Description('The reading direction of the feed: 0 uses the direction of the site language, 1 left to right, 2 right to left.')]
    #[Hidden([OperationType::LIST])]
    public int $rtl = 0;

    // The three objects have no default in the database, and the API drops an empty one, so a new news feed has to
    // name each with at least one property.
    #[Description('The description of the news feed, as HTML.')]
    #[Hidden([OperationType::LIST])]
    public string $description = '';

    // The sentence on updates goes once joomla/joomla-cms#49132 is in the project: until then a PATCH without
    // tags removes them.
    #[Description(
        'The tags of the news feed. Write a list of tag identifiers. Reading returns an object that maps each tag'
        . ' identifier to its title, or an empty list when there are no tags. Name them on every update: until the'
        . ' fault in the web services is fixed, an update without them removes all tags.'
    )]
    #[Hidden([OperationType::LIST])]
    #[Items('integer', [OperationType::CREATE, OperationType::UPDATE])]
    public array|object $tags = [];

    #[Description(
        'The display options of the news feed, such as show_feed_image. On create name at least one, an empty'
        . ' value keeps the default. Reading returns an empty list when none is set.'
    )]
    #[Hidden([OperationType::LIST])]
    #[Required([OperationType::CREATE])]
    public array|object $params;

    // The columns of the images and the metadata have no default, so a new news feed has to name both
    #[Description(
        'The images of the news feed. On create name at least one of its properties, it may be empty. An update that'
        . ' names it sets all of its properties: those it leaves out become empty.'
    )]
    #[Hidden([OperationType::LIST])]
    #[Required([OperationType::CREATE])]
    public NewsfeedImage $images;

    #[Description(
        'The metadata of the news feed. On create name at least one of its properties, it may be empty. An update'
        . ' that names it sets all of its properties: those it leaves out become empty.'
    )]
    #[Hidden([OperationType::LIST])]
    #[Required([OperationType::CREATE])]
    public NewsfeedMetadata $metadata;

    #[Description('The meta description conveyed in the description meta tag.')]
    #[Hidden([OperationType::LIST])]
    public string $metadesc = '';

    #[Description('The meta keywords, as a comma separated list.')]
    #[Hidden([OperationType::LIST])]
    public string $metakey = '';

    #[Description('The creation date and time. Defaults to the current time when omitted.')]
    #[Hidden([OperationType::LIST])]
    #[Optional([OperationType::CREATE])]
    public \DateTimeImmutable $created;

    #[Description('A display name shown instead of the author name.')]
    #[Hidden([OperationType::LIST])]
    public string $created_by_alias = '';

    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public \DateTimeImmutable $modified;

    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public int $version;

    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public int $hits;

    // The list joins these in for display. A single news feed does not report them, and they cannot be written.
    #[Description('The title of the content language. Null when the news feed is assigned to all languages.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $language_title = null;

    #[Description('The image code of the content language. Null when the news feed is assigned to all languages.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $language_image = null;

    #[Description('The name of the user who has the news feed checked out. Null when it is not checked out.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $editor = null;

    #[Description('The title of the view access level.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $access_level = null;

    #[Description('The title of the category.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $category_title = null;
}
