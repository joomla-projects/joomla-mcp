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

/**
 * Represents a news feed's `metadata` field.
 *
 * Keys match the raw registry stored in the `#__newsfeeds.metadata` column and the fields of the form.
 *
 * @since  __DEPLOY_VERSION__
 */
class NewsfeedMetadata
{
    #[Description('The robots meta tag. Accepts: index, follow / noindex, follow / index, nofollow / noindex, nofollow. An empty value uses the global setting.')]
    #[Example('index, follow')]
    public string $robots = '';

    #[Description('The rights others have to use this content, conveyed in the rights meta tag.')]
    public string $rights = '';
}
