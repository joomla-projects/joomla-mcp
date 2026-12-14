<?php

/**
 * @package     Joomla.API
 * @subpackage  com_categories
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Categories\Api\Definition\ListQuery;

use Joomla\CMS\WebService\Definition\Attribute\Property\Description;
use Joomla\CMS\WebService\Definition\Attribute\Property\Example;
use Joomla\CMS\WebService\Definition\ListQuery\BaseListQuery;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * The filters the categories list of the web services reads.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Categories extends BaseListQuery
{
    #[Description('Free text matched against the title, alias and note. "id:5" matches one identifier instead.')]
    #[Example('news')]
    public ?string $search = null;

    #[Description(
        'Only categories in this publication state: 1 published, 0 unpublished, 2 archived or -2 trashed. Omit to '
        . 'return published and unpublished categories.'
    )]
    #[Example(1)]
    public ?int $state = null;

    #[Description(
        'The field the result set is ordered by. Accepts: lft, id, title, alias, published, access, language, '
        . 'created_time, created_user_id or level. The default lft keeps the order of the tree.'
    )]
    #[Example('title')]
    public ?string $ordering = 'lft';

    #[Description('The ordering direction. Accepts: asc, desc.')]
    public ?string $direction = 'asc';
}
