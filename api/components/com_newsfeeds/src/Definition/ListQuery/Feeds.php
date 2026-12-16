<?php

/**
 * @package     Joomla.API
 * @subpackage  com_newsfeeds
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Newsfeeds\Api\Definition\ListQuery;

use Joomla\CMS\WebService\Definition\Attribute\Property\Description;
use Joomla\CMS\WebService\Definition\Attribute\Property\Example;
use Joomla\CMS\WebService\Definition\ListQuery\BaseListQuery;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * The ordering of the news feed list.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Feeds extends BaseListQuery
{
    #[Description(
        'The field the result set is ordered by. Accepts: id, name, alias, catid, category_title, published,'
        . ' access, access_level, created, created_by, ordering, language, language_title, publish_up, publish_down,'
        . ' cache_time or numarticles.'
    )]
    #[Example('created')]
    public ?string $ordering = 'name';

    #[Description('The ordering direction. Accepts: asc, desc.')]
    public ?string $direction = 'asc';
}
