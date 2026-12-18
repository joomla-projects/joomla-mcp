<?php

/**
 * @package     Joomla.Plugin
 * @subpackage  Mcp.Joomla
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Plugin\MCP\Joomla\Extension;

use Joomla\CMS\Event\Application\BeforeApiRouteEvent;
use Joomla\CMS\Event\MCP\RegisterAbilitiesEvent;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\ApiRouter;
use Joomla\CMS\WebService\Definition\Resource\ResourceHydrator;
use Joomla\CMS\WebService\Operation\OperationCompiler;
use Joomla\Component\Fields\Administrator\WebService\CustomFieldProvider;
use Joomla\Event\SubscriberInterface;
use Joomla\Plugin\MCP\Joomla\Resource\ApplicationConfig;
use Joomla\Plugin\MCP\Joomla\Resource\SysInfo;
use Joomla\Plugin\MCP\Joomla\Tool\PurgeCache\PurgeCache;
use Joomla\Plugin\MCP\Joomla\Tool\ResourceRead\ResourceReadTool;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Dispatcher\WebserviceDispatcher;
use Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Operation\OperationResultMapper;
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
        $applicationConfig = new ApplicationConfig();
        $sysInfo           = new SysInfo();

        $event->addAbility($applicationConfig);
        $event->addAbility($sysInfo);

        // Read-only tool variants of the resources, for clients that do not read resources on their own
        $event->addAbility(
            new ResourceReadTool($applicationConfig, 'getApplicationConfig', Text::_('PLG_MCP_JOOMLA_APPLICATION_CONFIG_TOOL_DESC')),
        );
        $event->addAbility(
            new ResourceReadTool($sysInfo, 'getSysInfo', Text::_('PLG_MCP_JOOMLA_SYSINFO_TOOL_DESC')),
        );

        // The values of the custom fields of the site are part of what a tool returns
        $customFields = new CustomFieldProvider();

        $provider = new WebserviceToolProvider(
            new OperationCompiler(),
            new WebserviceDispatcher(),
            $this->getApplication(),
            $this->getApiRouter(),
            Log::createDelegatedLogger(),
            resultMapper: new OperationResultMapper(new ResourceHydrator($customFields)),
        );

        foreach ($provider->getTools() as $tool) {
            $event->addAbility($tool);
        }
    }

    /**
     * Returns the router holding the routes of the web services plugins.
     *
     * The API application has asked the plugins for their routes before it dispatches. Anywhere else, such as the
     * backend form that lists the tools a client may use, nobody has, so the plugins are asked here.
     *
     * @return ApiRouter
     *
     * @since  __DEPLOY_VERSION__
     */
    private function getApiRouter(): ApiRouter
    {
        $application = $this->getApplication();

        if ($application->isClient('api')) {
            return Factory::getContainer()->get(ApiRouter::class);
        }

        $router = new ApiRouter($application);

        $dispatcher = $application->getDispatcher();

        PluginHelper::importPlugin('webservices', null, true, $dispatcher);
        $dispatcher->dispatch(
            'onBeforeApiRoute',
            new BeforeApiRouteEvent('onBeforeApiRoute', ['router' => $router, 'subject' => $application]),
        );

        return $router;
    }
}
