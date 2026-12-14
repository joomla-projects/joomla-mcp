<?php

/**
 * @package     Joomla.API
 * @subpackage  com_contact
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Contact\Api\Definition\ListQuery;

use Joomla\CMS\WebService\Definition\Attribute\Property\Description;
use Joomla\CMS\WebService\Definition\Attribute\Property\Example;
use Joomla\CMS\WebService\Definition\ListQuery\BaseListQuery;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * The ordering of the contact list.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Contact extends BaseListQuery
{
    #[Description(
        'The field the result set is ordered by. Accepts: id, name, alias, catid, category_title, user_id,'
        . ' published, access, access_level, created, created_by, ordering, featured, language, language_title,'
        . ' publish_up or publish_down.'
    )]
    #[Example('created')]
    public ?string $ordering = 'name';

    #[Description('The ordering direction. Accepts: asc, desc.')]
    public ?string $direction = 'asc';
}
