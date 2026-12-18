<?php

/**
 * @package     Joomla.API
 * @subpackage  com_redirect
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Component\Redirect\Api\Definition\Resource;

use Joomla\CMS\WebService\Definition\Attribute\Property\Description;
use Joomla\CMS\WebService\Definition\Attribute\Property\Example;
use Joomla\CMS\WebService\Definition\Attribute\Property\Guarded;
use Joomla\CMS\WebService\Definition\Attribute\Property\Required;
use Joomla\CMS\WebService\Definition\Resource\BaseResource;
use Joomla\CMS\WebService\Operation\OperationType;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * A redirect as the API reports and accepts it.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Redirect extends BaseResource
{
    #[Guarded]
    public int $id;

    #[Description('The address that is redirected, as the visitor requests it.')]
    #[Required([OperationType::CREATE])]
    #[Example('https://www.example.org/old-page')]
    public string $old_url;

    #[Description('The address the visitor is sent to.')]
    #[Required([OperationType::CREATE])]
    #[Example('https://www.example.org/new-page')]
    public ?string $new_url;

    #[Description('The HTTP status code the redirect answers with.')]
    #[Example(301)]
    public int $header = 301;

    #[Description('The state of the redirect: 1 enabled, 0 disabled, 2 archived or -2 trashed.')]
    #[Example(1)]
    public int $published = 1;

    #[Description('The page that linked to the old address when the redirect was recorded.')]
    public string $referer = '';

    #[Description('An internal note on the redirect.')]
    public string $comment = '';

    #[Description('The number of times the old address was requested.')]
    #[Guarded]
    public int $hits;

    #[Guarded]
    public \DateTimeImmutable $created_date;

    #[Guarded]
    public \DateTimeImmutable $modified_date;
}
