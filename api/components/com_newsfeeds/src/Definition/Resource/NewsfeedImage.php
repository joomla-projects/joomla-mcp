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

/**
 * Represents a news feed's `images` field.
 *
 * Keys match the raw registry stored in the `#__newsfeeds.images` column and the fields of the form.
 *
 * @since  __DEPLOY_VERSION__
 */
class NewsfeedImage
{
    #[Description('The path of the first image, relative to the site root.')]
    public string $image_first = '';

    #[Description('Where the first image floats: right, left or none. An empty value uses the global setting.')]
    public string $float_first = '';

    #[Description('The alternative text of the first image.')]
    public string $image_first_alt = '';

    #[Description('Set when the first image is decorative and therefore needs no alternative text.')]
    public bool $image_first_alt_empty = false;

    #[Description('The caption of the first image.')]
    public string $image_first_caption = '';

    #[Description('The path of the second image, relative to the site root.')]
    public string $image_second = '';

    #[Description('Where the second image floats: right, left or none. An empty value uses the global setting.')]
    public string $float_second = '';

    #[Description('The alternative text of the second image.')]
    public string $image_second_alt = '';

    #[Description('Set when the second image is decorative and therefore needs no alternative text.')]
    public bool $image_second_alt_empty = false;

    #[Description('The caption of the second image.')]
    public string $image_second_caption = '';
}
