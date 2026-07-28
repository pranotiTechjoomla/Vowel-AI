<?php
/**
* @version    CVS: 1.0.0
* @package    Com_Multiagency
* @author     Techjoomla <extensions@techjoomla.com>
* @copyright  Copyright (c) 2009-2017 TechJoomla. All rights reserved.
* @license    GNU General Public License version 2 or later; see LICENSE.txt
*/
// No direct access
defined('_JEXEC') or die;

JHtml::_('behavior.keepalive');
JHTML::_('bootstrap.tooltip');
JHtml::_('behavior.formvalidation');
JHtml::_('formbehavior.chosen', 'select');

JHtml::script( JUri::root().'media/com_multiagency/js/user.js' );
?>
<div class="row-fluid">
	<div class="page-header">
		<h2>
			<?php if (!empty($this->item->id)): ?>
				<?php echo JText::_('COM_MULTIAGENCY_EDIT_USER'); ?>
			<?php else: ?>
				<?php echo JText::_('COM_MULTIAGENCY_ADD_MULTIAGENCY_USER'); ?>
			<?php endif; ?>
		</h2>
	</div>
</div>

<form id="form-user" action="<?php echo JRoute::_('index.php?option=com_multiagency&task=user.save'); ?>" method="post" class="form-validate form-horizontal" enctype="multipart/form-data">
	<div class="row users-edit">
		<div class="col-xs-12 col-sm-7 col-md-5">
			<div class="control-group"><?php echo $this->form->renderField('first_name'); ?></div>
			<div class="control-group"><?php echo $this->form->renderField('last_name'); ?></div>
			<div class="control-group"><?php echo $this->form->renderField('email'); ?></div>
			<div class="control-group"><?php echo $this->form->renderField('multiagency_id'); ?></div>
			<div class="control-group"><?php echo $this->form->renderField('agency_role'); ?></div>
			<div>
				<div class="control-group center">
					<div class="controls">
						<button type="submit" class="validate btn btn-primary"><?php echo JText::_('JSUBMIT'); ?></button>
						<a class="btn btn-default" href="<?php echo JRoute::_('index.php?option=com_multiagency&view=users'); ?>"title="<?php echo JText::_('JCANCEL'); ?>">
							<?php echo JText::_('JCANCEL'); ?>
						</a>
					</div>
				</div>
			</div>

			<input type="hidden" name="jform[id]" value="<?php echo $this->item->id; ?>" />
			<?php if(empty($this->item->created_by)): ?>
				<input type="hidden" name="jform[created_by]" value="<?php echo JFactory::getUser()->id; ?>" />
			<?php else: ?>
				<input type="hidden" name="jform[created_by]" value="<?php echo $this->item->created_by; ?>" />
			<?php endif; ?>
			<input type="hidden" name="jform[checked_out]" value="<?php echo $this->item->checked_out; ?>" />
			<input type="hidden" name="jform[checked_out_time]" value="<?php echo $this->item->checked_out_time; ?>" />
			<input type="hidden" name="jform[ordering]" value="<?php echo $this->item->ordering; ?>" />
			<input type="hidden" name="option" value="com_multiagency"/>
			<input type="hidden" name="task" value="userform.save"/>
			<?php echo JHtml::_('form.token'); ?>
		</div>
	</div>
</form>
