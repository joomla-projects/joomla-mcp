<?php

/**
 * @package     Joomla.API
 * @subpackage  com_banners
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Banners\Api\Definition\Resource;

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
 * A banner as the API reports and accepts it.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Banner extends BaseResource
{
    #[Guarded]
    public int $id;

    #[Required([OperationType::CREATE])]
    public string $name;

    #[Description('The alias of the banner. Left empty, Joomla derives it from the name.')]
    public string $alias = '';

    #[Description('The identifier of the category, a category of the extension com_banners.')]
    #[Required([OperationType::CREATE])]
    #[Example(3)]
    public int $catid;

    #[Description('The publication state: 1 published, 0 unpublished, 2 archived or -2 trashed.')]
    #[Example(1)]
    public int $state = 1;

    #[Description('The language code. Use * for all languages.')]
    #[Example('*')]
    public string $language = '*';

    #[Description('Whether the banner is pinned, so that it is shown before the others: 1 pinned, 0 not.')]
    public int $sticky = 0;

    #[Description('The position among the banners of the category.')]
    public int $ordering = 0;

    #[Description('Keywords the banner is matched to pages with, as a comma separated list.')]
    public string $metakey = '';

    #[Description('The number of impressions bought. 0 stands for unlimited.')]
    public int $imptotal = 0;

    #[Description('The number of times the banner has been shown.')]
    #[Guarded]
    public int $impmade;

    #[Description('The number of times the banner has been clicked.')]
    #[Guarded]
    public int $clicks;

    #[Description(
        'How the banner was bought: -1 uses the default of the client or the component, 1 unlimited, 2 yearly, 3'
        . ' monthly, 4 weekly, 5 daily.'
    )]
    public int $purchase_type = -1;

    #[Description('When the banner starts being published. Null publishes it immediately.')]
    public ?\DateTimeImmutable $publish_up = null;

    #[Description('When the banner stops being published. Null never expires it.')]
    public ?\DateTimeImmutable $publish_down = null;

    #[Description('The identifier of the user who has the banner checked out. Null when it is not checked out.')]
    #[Guarded]
    public ?int $checked_out = null;

    #[Guarded]
    public ?\DateTimeImmutable $checked_out_time = null;

    // The list selects a subset of the columns, so the following are reported for a single banner only.
    // The description, the code and the params have no default in the database, so a new banner has to name them.
    #[Description('The Joomla content type of this item, always com_banners.banner.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public string $typeAlias;

    #[Description('The identifier of the client the banner belongs to. 0 stands for no client.')]
    #[Hidden([OperationType::LIST])]
    public int $cid = 0;

    #[Description('What the banner shows: 0 the image named in params, 1 the code in custombannercode.')]
    #[Hidden([OperationType::LIST])]
    public int $type = 0;

    #[Description('The address a click on the banner leads to.')]
    #[Hidden([OperationType::LIST])]
    #[Example('https://www.example.org')]
    public string $clickurl = '';

    #[Description('An internal description of the banner. May be empty.')]
    #[Hidden([OperationType::LIST])]
    #[Required([OperationType::CREATE])]
    public string $description;

    #[Description('The HTML shown for a banner of type 1. May be empty for a banner of type 0.')]
    #[Hidden([OperationType::LIST])]
    #[Required([OperationType::CREATE])]
    public string $custombannercode;

    #[Description('The image of the banner: imageurl, width, height and alt. Name at least one of them.')]
    #[Hidden([OperationType::LIST])]
    #[Required([OperationType::CREATE])]
    public object $params;

    #[Description('Whether the banner uses its own keyword prefix instead of the one of the client: 1 yes, 0 no.')]
    #[Hidden([OperationType::LIST])]
    public int $own_prefix = 0;

    #[Description('The keyword prefix of the banner.')]
    #[Hidden([OperationType::LIST])]
    public string $metakey_prefix = '';

    #[Description('Whether clicks are recorded per day: -1 uses the default of the client or the component, 0 no, 1 yes.')]
    #[Hidden([OperationType::LIST])]
    public int $track_clicks = -1;

    #[Description('Whether impressions are recorded per day: -1 uses the default of the client or the component, 0 no, 1 yes.')]
    #[Hidden([OperationType::LIST])]
    public int $track_impressions = -1;

    #[Description('When the impression and click counters are reset next. Null when they are never reset.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public ?\DateTimeImmutable $reset = null;

    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public \DateTimeImmutable $created;

    #[Description('The creating user identifier. A value of 0 uses the current user.')]
    #[Hidden([OperationType::LIST])]
    public int $created_by = 0;

    #[Description('A display name shown instead of the author name.')]
    #[Hidden([OperationType::LIST])]
    public string $created_by_alias = '';

    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public \DateTimeImmutable $modified;

    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public int $modified_by;

    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public int $version;

    // The list joins these in for display. A single banner does not report them, and they cannot be written.
    #[Description('The image code of the content language. Null when the banner is assigned to all languages.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $language_image = null;

    #[Description('The name of the user who has the banner checked out. Null when it is not checked out.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $editor = null;

    #[Description('The title of the category.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $category_title = null;

    #[Description('The name of the client. Null when the banner has no client.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $client_name = null;

    #[Description('How the client buys banners. Null when the banner has no client.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?int $client_purchase_type = null;
}
