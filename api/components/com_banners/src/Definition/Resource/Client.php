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
 * A banner client as the API reports and accepts it.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Client extends BaseResource
{
    #[Guarded]
    public int $id;

    #[Description('The name of the client.')]
    #[Required([OperationType::CREATE])]
    public string $name;

    #[Description('The name of the contact person at the client.')]
    #[Required([OperationType::CREATE])]
    public string $contact;

    #[Description('The publication state: 1 published, 0 unpublished, 2 archived or -2 trashed.')]
    #[Example(1)]
    public int $state = 1;

    #[Description('Keywords the banners of the client are matched to pages with, as a comma separated list.')]
    public string $metakey = '';

    #[Description('How the client buys banners: -1 uses the default of the component, 1 unlimited, 2 yearly, 3 monthly, 4 weekly, 5 daily.')]
    public int $purchase_type = -1;

    #[Description('The identifier of the user who has the client checked out. Null when it is not checked out.')]
    #[Guarded]
    public ?int $checked_out = null;

    #[Guarded]
    public ?\DateTimeImmutable $checked_out_time = null;

    // The list selects a subset of the columns, so the following are reported for a single client only.
    #[Description('The Joomla content type of this item, always com_banners.client.')]
    #[Guarded]
    #[Hidden([OperationType::LIST])]
    public string $typeAlias;

    #[Description('The email address of the contact person.')]
    #[Hidden([OperationType::LIST])]
    #[Example('contact@example.org')]
    public string $email = '';

    #[Description('Further notes on the client.')]
    #[Hidden([OperationType::LIST])]
    public string $extrainfo = '';

    #[Description('Whether the client uses its own keyword prefix instead of the one of the component: 1 yes, 0 no.')]
    #[Hidden([OperationType::LIST])]
    public int $own_prefix = 0;

    #[Description('The keyword prefix of the client.')]
    #[Hidden([OperationType::LIST])]
    public string $metakey_prefix = '';

    #[Description('Whether clicks are recorded per day: -1 uses the default of the component, 0 no, 1 yes.')]
    #[Hidden([OperationType::LIST])]
    public int $track_clicks = -1;

    #[Description('Whether impressions are recorded per day: -1 uses the default of the component, 0 no, 1 yes.')]
    #[Hidden([OperationType::LIST])]
    public int $track_impressions = -1;

    // The list counts the banners of each client. A single client does not report the counts, and they cannot be written.
    #[Description('The number of banners of the client.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public int $nbanners = 0;

    #[Description('The number of published banners of the client.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public int $count_published = 0;

    #[Description('The number of unpublished banners of the client.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public int $count_unpublished = 0;

    #[Description('The number of archived banners of the client.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public int $count_archived = 0;

    #[Description('The number of trashed banners of the client.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public int $count_trashed = 0;

    #[Description('The name of the user who has the client checked out. Null when it is not checked out.')]
    #[Guarded]
    #[Hidden([OperationType::READ])]
    public ?string $editor = null;
}
