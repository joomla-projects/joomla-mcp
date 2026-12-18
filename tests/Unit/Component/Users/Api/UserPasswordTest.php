<?php

/**
 * @package     Joomla.UnitTest
 * @subpackage  Users
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Tests\Unit\Component\Users\Api;

use Joomla\CMS\WebService\Definition\Resource\Schema\SchemaFactory;
use Joomla\CMS\WebService\Operation\OperationType;
use Joomla\Component\Users\Api\Definition\Resource\User;
use PHPUnit\Framework\TestCase;

/**
 * Test how the password of a user is taken.
 */
final class UserPasswordTest extends TestCase
{
    public function testAnUpdateTakesThePasswordWithoutARepetition(): void
    {
        // The web services repeat a new password themselves, for a new user and for an update
        foreach ([OperationType::CREATE, OperationType::UPDATE] as $operationType) {
            $properties = (new SchemaFactory())->create(User::class, $operationType)['properties'];

            self::assertArrayHasKey('password', $properties, $operationType->name);
            self::assertArrayNotHasKey('password2', $properties, $operationType->name);
        }
    }

    public function testThePasswordIsNeverReported(): void
    {
        foreach ([OperationType::READ, OperationType::LIST] as $operationType) {
            $properties = (new SchemaFactory())->create(User::class, $operationType)['properties'];

            self::assertArrayNotHasKey('password', $properties, $operationType->name);
            self::assertArrayNotHasKey('password2', $properties, $operationType->name);
        }
    }
}
