<?php

/**
 * @package     Joomla.API
 * @subpackage  com_banners
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Banners\Api\Definition\ListQuery;

use Joomla\CMS\WebService\Definition\Attribute\Property\Description;
use Joomla\CMS\WebService\Definition\Attribute\Property\Example;
use Joomla\CMS\WebService\Definition\ListQuery\BaseListQuery;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * The filters and the ordering of the banner list.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Banners extends BaseListQuery
{
    #[Description('Only banners in this publication state: 1 published, 0 unpublished, 2 archived or -2 trashed.')]
    public ?int $state = null;

    #[Description(
        'The field the result set is ordered by. Accepts: id, name, alias, state, ordering, language, catid,'
        . ' category_title, client_name, created, impmade, imptotal, clicks, publish_up, publish_down or sticky.'
    )]
    #[Example('clicks')]
    public ?string $ordering = 'name';

    #[Description('The ordering direction. Accepts: asc, desc.')]
    public ?string $direction = 'asc';
}
