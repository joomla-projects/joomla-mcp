<?php

/**
 * @package         Joomla.Administrator
 * @subpackage      com_mcp
 *
 * @copyright   (C) 2026 Open Source Matters, Inc. <https://www.joomla.org>
 * @license         GNU General Public License version 2 or later; see LICENSE.txt
 */

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

/** @var \Joomla\Component\MCP\Administrator\View\Client\HtmlView $this */

HTMLHelper::_('behavior.formvalidator');
HTMLHelper::_('behavior.keepalive');

?>

<form action="<?php echo Route::_('index.php?option=com_mcp&view=client&layout=edit&id=' . (int) $this->item->id); ?>"
      method="post" name="adminForm" id="adminForm" class="form-validate">

    <div class="main-card">
        <?php echo HTMLHelper::_('uitab.startTabSet', 'myTab', ['active' => 'details', 'recall' => true, 'breakpoint' => 768]); ?>

        <?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'details', Text::_('JDETAILS')); ?>
        <div class="row">
            <div class="col-lg-9">
                <div class="row">
                    <div class="col-md-12">
                        <?php echo $this->form->renderFieldset('details'); ?>
                    </div>
                </div>
            </div>
            <div class="col-lg-3">
                <?php echo $this->form->renderFieldset('details2'); ?>
            </div>
        </div>
        <?php echo HTMLHelper::_('uitab.endTab'); ?>

        <?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'tools', Text::_('COM_MCP_FIELDSET_TOOLS')); ?>
        <fieldset id="fieldset-tools" class="options-form">
            <legend><?php echo Text::_('COM_MCP_FIELDSET_TOOLS'); ?></legend>
            <?php echo $this->form->renderFieldset('tools'); ?>
        </fieldset>
        <?php echo HTMLHelper::_('uitab.endTab'); ?>

        <?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'resources', Text::_('COM_MCP_FIELDSET_RESOURCES')); ?>
        <fieldset id="fieldset-resources" class="options-form">
            <legend><?php echo Text::_('COM_MCP_FIELDSET_RESOURCES'); ?></legend>
            <?php echo $this->form->renderFieldset('resources'); ?>
        </fieldset>
        <?php echo HTMLHelper::_('uitab.endTab'); ?>

        <?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'prompts', Text::_('COM_MCP_FIELDSET_PROMPTS')); ?>
        <fieldset id="fieldset-prompts" class="options-form">
            <legend><?php echo Text::_('COM_MCP_FIELDSET_PROMPTS'); ?></legend>
            <?php echo $this->form->renderFieldset('prompts'); ?>
        </fieldset>
        <?php echo HTMLHelper::_('uitab.endTab'); ?>

        <?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'publishing', Text::_('JGLOBAL_FIELDSET_PUBLISHING')); ?>
        <div class="row">
            <div class="col-md-12">
                <fieldset id="fieldset-publishingdata" class="options-form">
                    <legend><?php echo Text::_('JGLOBAL_FIELDSET_PUBLISHING'); ?></legend>
                    <div>
                        <?php echo $this->form->renderFieldset('publish'); ?>
                    </div>
                </fieldset>
            </div>
        </div>
        <?php echo HTMLHelper::_('uitab.endTab'); ?>
        <?php echo HTMLHelper::_('uitab.endTabSet'); ?>
    </div>

    <input type="hidden" name="task" value="">
    <?php echo HTMLHelper::_('form.token'); ?>
</form>
