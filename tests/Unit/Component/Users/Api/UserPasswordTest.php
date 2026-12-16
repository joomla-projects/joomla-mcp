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
    public function testAnUpdateTakesThePasswordAndItsRepetition(): void
    {
        // The web services refuse an update with a password that is not repeated
        $properties = (new SchemaFactory())->create(User::class, OperationType::UPDATE)['properties'];

        self::assertArrayHasKey('password', $properties);
        self::assertArrayHasKey('password2', $properties);
    }

    public function testANewUserNeedsNoRepetition(): void
    {
        // The web services repeat the password of a new user themselves
        $properties = (new SchemaFactory())->create(User::class, OperationType::CREATE)['properties'];

        self::assertArrayHasKey('password', $properties);
        self::assertArrayNotHasKey('password2', $properties);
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
