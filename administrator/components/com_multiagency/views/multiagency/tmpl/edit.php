<?php
/**
 * @version    CVS: 1.0.0
 * @package    Com_multiagency
 * @author     Techjoomla <contact@techjoomla.com>
 * @copyright  2017 Techjoomla
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */
// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Layout\LayoutHelper;

JHtml::addIncludePath(JPATH_COMPONENT . '/helpers/html');
JHTML::_('bootstrap.tooltip');
JHtml::_('behavior.formvalidation');
JHtml::_('formbehavior.chosen', 'select');
JHtml::_('behavior.keepalive');

// Import CSS
$document = JFactory::getDocument();
$document->addStyleSheet(JUri::root() . 'media/com_multiagency/css/form.css');
$document->addScript(JUri::root(true) . '/media/com_multiagency/js/multiagency.js');
?>
<script type="text/javascript">
	js = jQuery.noConflict();
	js(document).ready(function () {

	js('input:hidden.country_id').each(function(){
		var name = js(this).attr('name');
		if(name.indexOf('country_idhidden')){
			js('#jform_country_id option[value="'+js(this).val()+'"]').attr('selected',true);
		}
	});
	js("#jform_country_id").trigger("liszt:updated");
	js('input:hidden.state_id').each(function(){
		var name = js(this).attr('name');
		if(name.indexOf('state_idhidden')){
			js('#jform_state_id option[value="'+js(this).val()+'"]').attr('selected',true);
		}
	});
	js("#jform_state_id").trigger("liszt:updated");
	});

	Joomla.submitbutton = function (task) {
		if (task == 'multiagency.cancel') {
			Joomla.submitform(task, document.getElementById('multiagency-form'));
		}
		else {

			if (task != 'multiagency.cancel' && document.formvalidator.isValid(document.id('multiagency-form'))) {

				Joomla.submitform(task, document.getElementById('multiagency-form'));
			}
			else {
				alert('<?php echo $this->escape(JText::_('JGLOBAL_VALIDATION_FORM_FAILED')); ?>');
			}
		}
	}
</script>
<form action="<?php echo JRoute::_('index.php?option=com_multiagency&view=multiagency&layout=edit&id=' . (int) $this->item->id); ?>" method="post" enctype="multipart/form-data" name="adminForm" id="multiagency-form" class="form-validate">
	<div class="form-horizontal">
		<?php echo JHtml::_('bootstrap.startTabSet', 'myTab', array('active' => 'general')); ?>
		<?php echo JHtml::_('bootstrap.addTab', 'myTab', 'general', JText::_('COM_MULTIAGENCY_TITLE_MULTIAGENCY', true)); ?>
		<div class="row-fluid">
			<div class="span10 form-horizontal">
				<fieldset class="adminform">
					<input type="hidden" name="jform[id]" value="<?php echo $this->item->id; ?>" />
					<input type="hidden" name="jform[ordering]" value="<?php echo $this->item->ordering; ?>" />
					<input type="hidden" name="jform[state]" value="<?php echo $this->item->state; ?>" />
					<input type="hidden" name="jform[checked_out]" value="<?php echo $this->item->checked_out; ?>" />
					<input type="hidden" name="jform[checked_out_time]" value="<?php echo $this->item->checked_out_time; ?>" />
					<?php echo $this->form->renderField('created_by'); ?>
					<?php echo $this->form->renderField('modified_by'); ?>
					<?php echo $this->form->renderField('title'); ?>
					<div class="control-group">
						<div class="control-label">
							<?php echo $this->form->getLabel('manager_id'); ?>
						</div>
						<div class="controls">
							<?php echo JHtml::_( 'select.genericlist', $this->managerList, 'jform[manager_id]', 'class="chzn-done" size="1"', 'id', 'username', $this->item->manager_id, 'jform_manager_id'); ?>
						</div>
					</div>
					<div class="control-group">
						<div class="control-label">
							<?php //echo $this->form->getLabel('country_id'); ?>
						</div>
						<div class="controls">
							<?php //echo JHtml::_( 'select.genericlist', $this->countryList, 'jform[country_id]', 'class="chzn-done" size="1" onchange="comMultiagency.multiagency.generateStoreState(1)"', 'id', 'country', $this->item->country_id, 'jform_country_id'); ?>
						</div>
					</div>
					<div class="control-group">
						<div class="control-label">
							<?php //echo $this->form->getLabel('state_id'); ?>
						</div>
						<div class="controls">
							<?php //echo JHtml::_( 'select.genericlist', $this->stateList, 'jform[state_id]', 'class="chzn-done" size="1"', 'id', 'region', $this->item->state_id, 'jform_state_id'); ?>
						</div>
					</div>
				</fieldset>
			</div>
		</div>
		<?php echo JHtml::_('bootstrap.endTab'); ?>
		<?php
		// Loading joomla's params layout to show the fields and field group added for the course.
		echo LayoutHelper::render('joomla.edit.params', $this); ?>
			
		<?php if (JFactory::getUser()->authorise('core.admin','multiagency')) : ?>
			<?php echo JHtml::_('bootstrap.addTab', 'myTab', 'permissions', JText::_('JGLOBAL_ACTION_PERMISSIONS_LABEL', true)); ?>
			<?php echo $this->form->getInput('rules'); ?>
			<?php echo JHtml::_('bootstrap.endTab'); ?>
		<?php endif;?>
		<?php echo JHtml::_('bootstrap.endTabSet'); ?>
		<input type="hidden" name="task" value=""/>
		<?php echo JHtml::_('form.token'); ?>
	</div>
</form>
