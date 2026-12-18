<?php

/**
 * @package     Joomla.Platform
 * @subpackage  WebService
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\Plugin\MCP\Joomla\Tool\WebserviceWrapper\Application;

use Joomla\CMS\Application\ActiveRouteAwareInterface;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Document\JsonapiDocument;
use Joomla\Input\Input;
use Joomla\Registry\Registry;

/**
 * Isolated API application context used while dispatching an internal web service request.
 *
 * The application reuses the outer application's configuration, container, event dispatcher, session, language and
 * identity. Request, document, response body and headers remain local to the internal dispatch. Existing external REST
 * requests continue to use the normal ApiApplication without any changes.
 *
 * @since  __DEPLOY_VERSION__
 */
final class ApiApplication extends CMSApplication implements ActiveRouteAwareInterface
{
    /**
     * @since  __DEPLOY_VERSION__
     */
    public function __construct(CMSApplication $parent, Input $input, private readonly Registry $activeRoute = new Registry())
    {
        $this->name     = 'api';
        $this->clientId = 3;

        parent::__construct(
            $input,
            $parent->getConfig(),
            null,
            $parent->getContainer(),
        );

        $this->document = new JsonapiDocument();
        $this->loadIdentity($parent->getIdentity());
        $this->loadLanguage($parent->getLanguage());

        $this->setDispatcher($parent->getDispatcher());
        $this->setSession($parent->getSession());
    }

    /**
     * The route of the web service this application dispatches, for the dispatchers that decide on access by it.
     *
     * @since  __DEPLOY_VERSION__
     */
    public function getActiveRoute(): ?Registry
    {
        return $this->activeRoute;
    }

    /**
     * Prevents an internal controller from terminating the outer MCP request.
     *
     * @since  __DEPLOY_VERSION__
     */
    public function close($code = 0)
    {
        throw new ApplicationClosed('The internal API application was closed.', (int) $code);
    }

    /**
     * Suppresses direct header output. Headers remain available through the application response state.
     *
     * @since  __DEPLOY_VERSION__
     */
    public function sendHeaders()
    {
        return $this;
    }

    /**
     * The internal application is dispatched explicitly and is never executed as a top-level application.
     *
     * @since  __DEPLOY_VERSION__
     */
    protected function doExecute()
    {
    }
}
