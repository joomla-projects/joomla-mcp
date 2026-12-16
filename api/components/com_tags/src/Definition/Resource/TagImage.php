<?php

/**
 * @package     Joomla.API
 * @subpackage  com_tags
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Tags\Api\Definition\Resource;

use Joomla\CMS\WebService\Definition\Attribute\Property\Description;

/**
 * Represents a tag's `images` field.
 *
 * Keys match the raw registry stored in the `#__tags.images` column and the fields of the form.
 *
 * @since  __DEPLOY_VERSION__
 */
class TagImage
{
    #[Description('The path of the intro image, relative to the site root.')]
    public string $image_intro = '';

    #[Description('Where the intro image floats: right, left or none. An empty value uses the global setting.')]
    public string $float_intro = '';

    #[Description('The alternative text of the intro image.')]
    public string $image_intro_alt = '';

    #[Description('The caption of the intro image.')]
    public string $image_intro_caption = '';

    #[Description('The path of the full image, relative to the site root.')]
    public string $image_fulltext = '';

    #[Description('Where the full image floats: right, left or none. An empty value uses the global setting.')]
    public string $float_fulltext = '';

    #[Description('The alternative text of the full image.')]
    public string $image_fulltext_alt = '';

    #[Description('The caption of the full image.')]
    public string $image_fulltext_caption = '';
}
