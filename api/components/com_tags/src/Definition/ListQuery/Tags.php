<?php

/**
 * @package     Joomla.API
 * @subpackage  com_tags
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Tags\Api\Definition\ListQuery;

use Joomla\CMS\WebService\Definition\Attribute\Property\Description;
use Joomla\CMS\WebService\Definition\Attribute\Property\Example;
use Joomla\CMS\WebService\Definition\ListQuery\BaseListQuery;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * The filters the tags list of the web services reads.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Tags extends BaseListQuery
{
    #[Description('Free text matched against the title, alias and note. "id:5" matches one identifier instead.')]
    #[Example('red')]
    public ?string $search = null;

    #[Description(
        'The field the result set is ordered by. Accepts: lft, id, title, alias, published, access, language, '
        . 'created_time, created_user_id, level or path. The default lft keeps the order of the tree.'
    )]
    #[Example('title')]
    public ?string $ordering = 'lft';

    #[Description('The ordering direction. Accepts: asc, desc.')]
    public ?string $direction = 'asc';
}
