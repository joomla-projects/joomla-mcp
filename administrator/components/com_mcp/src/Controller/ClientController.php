<?php

declare(strict_types=1);

namespace Joomla\Component\MCP\Administrator\Controller;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Component\MCP\Administrator\Helper\ConnectionCheck;
use Joomla\Component\MCP\Administrator\Helper\TokenHelper;
use Joomla\Http\HttpFactory;

/**
 * MCP Controller for a single record.
 *
 * @since  __DEPLOY_VERSION__
 */
class ClientController extends FormController
{
    /**
     * The default view for the list.
     *
     * @var    string
     * @since  __DEPLOY_VERSION__
     */
    protected $view_list = 'clients';

    /**
     * Method to regenerate the client token.
     *
     * @return  void
     *
     * @since  __DEPLOY_VERSION__
     */
    public function regenerateToken()
    {
        // Check for request forgeries.
        $this->checkToken();

        $app   = $this->app;
        $model = $this->getModel();
        $id    = $app->getInput()->getInt('id');

        if (!$id) {
            $app->enqueueMessage(Text::_('COM_MCP_ERROR_INVALID_ID'), 'error');
            $this->setRedirect(Route::_('index.php?option=com_mcp&view=clients', false));
            return;
        }

        // Load the item
        $item = $model->getItem($id);

        if (!$item || !$item->id) {
            $app->enqueueMessage(Text::_('COM_MCP_ERROR_ITEM_NOT_FOUND'), 'error');
            $this->setRedirect(Route::_('index.php?option=com_mcp&view=clients', false));
            return;
        }

        // Generate a new token seed; the client token is derived from it
        $data = [
            'id'           => $id,
            'client_token' => TokenHelper::generateSeed(),
        ];

        if ($model->save($data)) {
            $app->enqueueMessage(Text::_('COM_MCP_TOKEN_REGENERATED_SUCCESS'), 'message');
        } else {
            $app->enqueueMessage(Text::_('COM_MCP_TOKEN_REGENERATED_ERROR'), 'error');
        }

        // Redirect back to the edit view
        $this->setRedirect(Route::_('index.php?option=com_mcp&view=client&layout=edit&id=' . $id, false));
    }

    /**
     * Method to test the connection to the MCP endpoint with the client token.
     *
     * @return  void
     *
     * @since  __DEPLOY_VERSION__
     */
    public function testConnection()
    {
        // Check for request forgeries.
        $this->checkToken();

        $id   = $this->input->getInt('id');
        $item = $id ? $this->getModel()->getItem($id) : false;

        if (!$item || !$item->id) {
            $this->setRedirect(Route::_('index.php?option=com_mcp&view=clients', false), Text::_('COM_MCP_ERROR_ITEM_NOT_FOUND'), 'error');

            return;
        }

        $http   = (new HttpFactory())->getHttp(['follow_location' => false]);
        $result = (new ConnectionCheck($http))->run(Uri::root() . 'api/index.php/v1/mcp', $item->client_token);

        // The arguments can contain text from the response
        $args = array_map(fn (string $arg): string => htmlspecialchars($arg, ENT_QUOTES, 'UTF-8'), $result['args']);

        $this->setRedirect(
            Route::_('index.php?option=com_mcp&view=client&layout=edit&id=' . $id, false),
            Text::sprintf($result['key'], ...$args),
            $result['type']
        );
    }
}
