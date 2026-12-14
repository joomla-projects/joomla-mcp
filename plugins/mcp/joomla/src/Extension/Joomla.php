<?php

/**
 * @package     Joomla.Plugin
 * @subpackage  Mcp.Joomla
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Plugin\MCP\Joomla\Extension;

use Joomla\CMS\Event\MCP\RegisterAbilitiesEvent;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\WebService\Operation\OperationCompiler;
use Joomla\Event\SubscriberInterface;
use Joomla\Plugin\MCP\Joomla\Resource\ApplicationConfig;
use Joomla\Plugin\MCP\Joomla\Resource\SysInfo;
use Joomla\Plugin\MCP\Joomla\Tool\PurgeCache\PurgeCache;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Dispatcher\WebserviceDispatcher;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\WebserviceToolProvider;

/**
 * Registers Joomla MCP abilities.
 *
 * @since  __DEPLOY_VERSION__
 */
final class Joomla extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [
            'onMcpRegisterAbilities' => 'registerAbilities',
        ];
    }

    public function registerAbilities(RegisterAbilitiesEvent $event): void
    {
        $this->loadLanguage();

        $event->addAbility(new PurgeCache());
        $event->addAbility(new ApplicationConfig());
        $event->addAbility(new SysInfo());

        $provider = new WebserviceToolProvider(
            new OperationCompiler(),
            new WebserviceDispatcher(),
            $this->getApplication(),
            $this->getApplication()->getApiRouter(),
            Log::createDelegatedLogger(),
        );

        foreach ($provider->getTools() as $tool) {
            $event->addAbility($tool);
        }
    }
}
