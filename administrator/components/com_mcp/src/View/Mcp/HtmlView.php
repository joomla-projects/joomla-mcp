<?php

declare(strict_types=1);

namespace Joomla\Component\MCP\Administrator\View\Mcp;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\GenericDataException;
use Joomla\CMS\MVC\View\HtmlView as BaseHtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;

class HtmlView extends BaseHtmlView
{
    protected $form;
    protected $item;
    protected mixed $state;

    public function display($tpl = null)
    {
        $model       = $this->getModel();
        $this->form  = $model->getForm();
        $this->item  = $model->getItem();
        $this->state = $model->getState();

        if ($this->item === false) {
            throw new GenericDataException(Text::_('COM_MCP_ERROR_ITEM_NOT_FOUND'), 404);
        }

        $this->addToolbar();

        parent::display($tpl);
    }

    protected function addToolbar()
    {
        $user = Factory::getApplication()->getIdentity();

        $isNew = ($this->item->id == 0);
        ToolbarHelper::title($isNew ? Text::_('COM_MCP_FORM_TITLE_NEW') : Text::_('COM_MCP_FORM_TITLE_EDIT'), 'cog');

        // Add regenerate token and test connection buttons for existing items
        if (!$isNew) {
            $toolbar = $this->getDocument()->getToolbar();
            $toolbar->standardButton('refresh', 'COM_MCP_TOOLBAR_REGENERATE_TOKEN', 'mcp.regenerateToken')
                ->icon('icon-refresh')
                ->listCheck(false);
            $toolbar->standardButton('link', 'COM_MCP_TOOLBAR_TEST_CONNECTION', 'mcp.testConnection')
                ->icon('icon-link')
                ->listCheck(false);
        }

        ToolbarHelper::apply('mcp.apply');
        ToolbarHelper::save('mcp.save');
        ToolbarHelper::cancel('mcp.cancel');

        if ($user->authorise('core.admin', 'com_mcp') || $user->authorise('core.options', 'com_mcp')) {
            ToolbarHelper::preferences('com_mcp');
        }
    }
}
