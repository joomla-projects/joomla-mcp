<?php

/**
 * Joomla! Content Management System
 *
 * @copyright  (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

namespace Joomla\CMS\Application;

use Joomla\Registry\Registry;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Interface for applications that know the web service route they are serving.
 *
 * The dispatchers of the web services read the route to decide whether a request needs a permission and for which
 * component. An application that dispatches a web service without being the API application implements this to tell
 * them.
 *
 * @since  __DEPLOY_VERSION__
 */
interface ActiveRouteAwareInterface
{
    /**
     * Returns the active route, with its variables under "vars".
     *
     * @return  ?Registry  The route, or null while no route has been matched
     *
     * @since   __DEPLOY_VERSION__
     */
    public function getActiveRoute(): ?Registry;
}
