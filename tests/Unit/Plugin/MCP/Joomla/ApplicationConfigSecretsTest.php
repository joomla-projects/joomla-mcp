<?php

/**
 * @package     Joomla.UnitTest
 * @subpackage  Plugin.MCP
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Tests\Unit\Plugin\MCP\Joomla;

use Joomla\CMS\WebService\Definition\Attribute\Resource\AdditionalProperties;
use Joomla\CMS\WebService\Definition\Resource\Schema\SchemaFactory;
use Joomla\CMS\WebService\Operation\OperationType;
use Joomla\Component\Config\Api\Definition\Resource\ApplicationConfig as ApplicationConfigDefinition;
use Joomla\Plugin\MCP\Joomla\Resource\ApplicationConfig;
use PHPUnit\Framework\TestCase;

/**
 * Test that the secrets of the global configuration stay where they are.
 */
final class ApplicationConfigSecretsTest extends TestCase
{
    private const SECRETS = [
        'password',
        'secret',
        'smtppass',
        'proxy_pass',
        'redis_server_auth',
        'session_redis_server_auth',
        'dbsslkey',
        'smtp_oauth2_client_id',
        'smtp_oauth2_client_secret',
        'smtp_oauth2_refresh_token',
    ];

    public function testTheResourceReportsNoSecret(): void
    {
        self::assertSame([], array_values(array_intersect(self::SECRETS, (new ApplicationConfig())->getAllowedFields())));
    }

    public function testTheDefinitionNeitherReportsNorAcceptsASecret(): void
    {
        $factory = new SchemaFactory();

        foreach ([OperationType::READ, OperationType::LIST, OperationType::CREATE, OperationType::UPDATE] as $operationType) {
            $properties = array_keys($factory->create(ApplicationConfigDefinition::class, $operationType)['properties']);

            self::assertSame([], array_values(array_intersect(self::SECRETS, $properties)), $operationType->name);
        }
    }

    public function testSettingsTheDefinitionDoesNotNameAreNotPassedOn(): void
    {
        // A definition that takes unknown properties would pass on every secret that is added to the configuration
        // later. Name the secrets above before this is allowed.
        $attributes = (new \ReflectionClass(ApplicationConfigDefinition::class))->getAttributes(AdditionalProperties::class);

        self::assertSame([], $attributes);
    }
}
