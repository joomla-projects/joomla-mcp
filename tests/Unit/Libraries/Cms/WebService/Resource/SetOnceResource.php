<?php

/**
 * @package     Joomla.UnitTest
 * @subpackage  WebService
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Tests\Unit\Libraries\Cms\WebService\Resource;

use Joomla\CMS\WebService\Definition\Attribute\Property\Guarded;
use Joomla\CMS\WebService\Definition\Resource\BaseResource;
use Joomla\CMS\WebService\Operation\OperationType;

/**
 * A resource with a property that is set when the record is created and stays as it is afterwards.
 */
final class SetOnceResource extends BaseResource
{
    #[Guarded([OperationType::UPDATE])]
    public string $kind = '';

    public string $title = '';
}
