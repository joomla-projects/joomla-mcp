<?php

declare(strict_types=1);

namespace Joomla\Component\MCP\Administrator\Model;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\Component\MCP\Administrator\Helper\TokenHelper;
use Joomla\Database\ParameterType;

/**
 * MCP Model for a single record.
 *
 * @since  __DEPLOY_VERSION__
 */
class ClientModel extends AdminModel
{
    /**
     * Method to get a table object, load it if necessary.
     *
     * @param   string  $name     The table name. Optional.
     * @param   string  $prefix   The class prefix. Optional.
     * @param   array   $options  Configuration array for model. Optional.
     *
     * @return  \Joomla\CMS\Table\Table  A \Joomla\CMS\Table\Table object
     *
     * @since  __DEPLOY_VERSION__
     */

    public function getTable($name = 'Client', $prefix = 'Administrator', $options = [])
    {
        return parent::getTable($name, $prefix, $options);
    }

    /**
     * Method to get the data that should be injected in the form.
     *
     * @return  mixed  The data for the form.
     *
     * @since  __DEPLOY_VERSION__
     */
    protected function loadFormData()
    {
        // Check the session for previously entered form data.
        $app  = Factory::getApplication();
        $data = $app->getUserState('com_mcp.edit.client.data', []);

        if (empty($data)) {
            // getItem() returns false for a record that does not exist
            $data = $this->getItem() ?: [];
        }
        $this->preprocessData('com_mcp.client', $data);

        return $data;
    }

    /**
     * Method to get a single record.
     *
     * Replaces the stored seed in client_token with the derived client token, so the
     * form shows the token to use and the seed never reaches the browser.
     *
     * @param   integer  $pk  The id of the primary key.
     *
     * @return  \stdClass|false  Object on success, false on failure.
     *
     * @since   __DEPLOY_VERSION__
     */
    public function getItem($pk = null)
    {
        $item = parent::getItem($pk);

        if ($item && !empty($item->id) && !empty($item->client_token)) {
            $item->client_token = TokenHelper::buildToken((int) $item->id, $item->client_token);
        }

        return $item;
    }

    /**
     * Method to validate the form data.
     *
     * The client_token field only displays the derived token; it is dropped here so a
     * form save never overwrites the stored seed. The seed is written by
     * ClientTable::check() and ClientController::regenerateToken() only.
     *
     * @param   \Joomla\CMS\Form\Form  $form   The form to validate against.
     * @param   array                   $data   The data to validate.
     * @param   string                  $group  The name of the field group to validate.
     *
     * @return  array|boolean  Array of filtered data if valid, false otherwise.
     *
     * @since   __DEPLOY_VERSION__
     */
    public function validate($form, $data, $group = null)
    {
        $data = parent::validate($form, $data, $group);

        if (\is_array($data)) {
            unset($data['client_token']);
        }

        return $data;
    }

    /**
     * Method to get the record form.
     *
     * @param   array    $data      Data for the form.
     * @param   boolean  $loadData  True if the form is to load its own data (default case), false otherwise.
     *
     * @return  \Joomla\CMS\Form\Form|boolean  A \Joomla\CMS\Form\Form object on success, false on failure
     *
     * @since   __DEPLOY_VERSION__
     */
    public function getForm($data = [], $loadData = true)
    {
        // Get the form.
        $form = $this->loadForm('com_mcp.client', 'client', ['control' => 'jform', 'load_data' => $loadData]);

        if (empty($form)) {
            return false;
        }

        // Existing clients without a saved selection retain access to all registered abilities of that kind.
        foreach (['tools_mode', 'resources_mode', 'prompts_mode'] as $mode) {
            if ($form->getValue('id') && $form->getValue($mode, 'params') === null) {
                $form->setValue($mode, 'params', 'exclude');
            }
        }

        return $form;
    }

    /**
     * Get user object by token
     *
     * @param   string  $token  The client token to search for
     *
     * @return  object|null  The MCP client object or null if not found
     *
     * @since   __DEPLOY_VERSION__
     */
    public function getUserByToken($token): ?object
    {
        if (empty($token) || !\is_string($token)) {
            return null;
        }

        $result = $this->getByToken($token);

        return $result ? (object) $result : null;
    }

    /**
     * Get an access token from the database by token
     *
     * The token is base64("algo:id:hmac"); the record is loaded by id and the HMAC is
     * compared with the one derived from the stored seed and the site secret.
     *
     * @param string $token  The token to look up
     * @return array|null  The access token data or null if not found
     * @since __DEPLOY_VERSION__
     */
    public function getByToken(string $token): ?array
    {
        $parsed = TokenHelper::parseToken($token);

        if ($parsed === null) {
            return null;
        }

        $db    = $this->getDatabase();
        $query = $db->createQuery();
        $query->select('*')
            ->from($db->quoteName('#__mcp'))
            ->where($db->quoteName('id') . ' = :id')
            ->where($db->quoteName('state') . ' = 1')
            ->bind(':id', $parsed['id'], ParameterType::INTEGER);
        $db->setQuery($query);

        try {
            $result = $db->loadAssoc();
        } catch (\RuntimeException $e) {
            return null;
        }

        if (!$result || !TokenHelper::verify($parsed['hmac'], (string) $result['client_token'], $parsed['algo'])) {
            return null;
        }

        // Never hand the stored seed to callers
        $result['client_token'] = $token;

        return $result;
    }

    /**
     * Method to allow derived classes to preprocess the form.
     */
    protected function preprocessForm(\Joomla\CMS\Form\Form $form, $data, $group = 'mcp')
    {
        parent::preprocessForm($form, $data, $group);

        // Generate a sort list for the "ordering" field
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)
            ->select(['ordering AS value', 'client_name AS text'])
            ->from($db->quoteName('#__mcp'))
            ->order($db->quoteName('ordering') . ' ASC');

        $options = $db->setQuery($query)->loadObjectList();

        if ($options) {
            $element = $form->getFieldXml('ordering');

            if ($element) {
                foreach ($options as $option) {
                    // Add the options directly to the XML element
                    $element->addChild('option', htmlspecialchars($option->text))
                        ->addAttribute('value', (string) $option->value);
                }
            }
        }
    }
}
