<?php
/**
 * @package     TjCompetency
 * @subpackage  com_tjcompetency
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2021 Techjoomla. All rights reserved.
 * @license     http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */

// No direct access to this file
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

HTMLHelper::addIncludePath(JPATH_COMPONENT . '/helpers/html');

HTMLHelper::_('jquery.token');
HTMLHelper::_('behavior.formvalidator');
HTMLHelper::_('behavior.keepalive');

$client = $this->form->getValue('client');

$clientUrlAppend = '';

if (!empty($client))
{
	$clientUrlAppend = '&client=' . $client;
}

?>

<form action="<?php echo Route::_('index.php?option=com_tjcompetency&view=skillcontentmap&layout=edit&id=' . (int) $this->item->id . $clientUrlAppend, false);?>" method="post" enctype="multipart/form-data" name="adminForm" id="adminForm" class="form-validate">
	<div class="form-horizontal">
		<?php //echo HTMLHelper::_('bootstrap.startTabSet', 'myTab', array('active' => 'general')); ?>
		<?php //echo HTMLHelper::_('bootstrap.addTab', 'myTab', 'general', Text::_('COM_TJCOMPETENCY_VIEW_COMPETENCY_SKILLCONTENTMAP_TAB')); ?>
		<div class="row">
			<div class="col-sm-9">
			<?php echo $this->form->renderField('client'); ?>
			<?php
			if (empty($client))
			{
				?>
				<div class="clearfix bold">
					<?php
						echo Text::_('COM_COMPETENCY_COMPETENCY_SKILLCONTENTMAP_FORM_NO_CONTENT_TYPE');
					?>
				</div>
			</div>
			<?php
			}
			else
			{
			?>
			<?php //echo LayoutHelper::render('joomla.edit.params', $this); ?>
			<?php echo $this->form->renderField('skill_id'); ?>
			<?php echo $this->form->renderField('scale_id'); ?>
			<?php //echo $this->form->renderField('client_id'); ?>
			<?php echo $this->form->renderField('description'); ?>
		</div>
		<div class="col-sm-3">
			<div class="form-vertical">
				<div class="row-fluid">
			<?php echo $this->form->renderField('state'); ?>
			<?php echo $this->form->renderField('created_on'); ?>
			<?php echo $this->form->renderField('outcome_rule'); ?>
			<?php echo $this->form->getInput('created_by'); ?>
			<?php echo $this->form->getInput('modified_on'); ?>
			<?php echo $this->form->getInput('modified_by'); ?>
			<?php echo $this->form->getInput('ordering'); ?>
			<?php echo $this->form->getInput('checked_out'); ?>
			<?php echo $this->form->getInput('checked_out_time'); ?>

		<?php } ?>
				</div>
			</div>
		</div>
		</div>
		<?php // echo HTMLHelper::_('bootstrap.endTab'); ?>
		<input type="hidden" name="task" value="" />
		<?php echo HTMLHelper::_('form.token'); ?>
	</div>
</form>