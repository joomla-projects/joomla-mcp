<?php

namespace Joomla\Tests\Unit\Libraries\Cms\WebService\Operation\Fixture\Shop\Definition\Resource;

use Joomla\CMS\WebService\Definition\Attribute\Property\Guarded;
use Joomla\CMS\WebService\Definition\Resource\BaseResource;

final class Product extends BaseResource
{
    #[Guarded]
    public int $id = 0;

    public string $title;
}
