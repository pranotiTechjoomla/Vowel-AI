<?php
/**
* @version    CVS: 1.0.0
* @package    Com_Multiagency
* @author     Techjoomla <contact@techjoomla.com>
* @copyright  2017 Techjoomla
* @license    GNU General Public License version 2 or later; see LICENSE.txt
*/

// No direct access
defined('_JEXEC') or die;

JHtml::_('behavior.keepalive');
JHTML::_('bootstrap.tooltip');
JHtml::_('behavior.formvalidation');
JHtml::_('formbehavior.chosen', 'select');

// Load admin language file
$lang = JFactory::getLanguage();
$lang->load('com_multiagency', JPATH_SITE);
$doc = JFactory::getDocument();
$doc->addScript(JUri::base() . '/media/com_multiagency/js/licence.js');
$user    = JFactory::getUser();
$canEdit    = $user->authorise('core.edit', 'com_multiagency');
JText::script('COM_MULTIAGENCY_LICENCES_TOTAL_SEATS_ERROR');
JText::script('COM_MULTIAGENCY_LICENCES_TOTAL_SEATS_NEGATIVE_ERROR');
JText::script('COM_MULTIAGENCY_LICENCES_START_DATE_ERROR');
JText::script('COM_MULTIAGENCY_LICENCES_END_DATE_ERROR');
JText::script('COM_MULTIAGENCY_LICENCES_END_START_DATE_ERROR');
JText::script('COM_MULTIAGENCY_LICENCES_START_END_DATE_ERROR');
JText::script('COM_MULTIAGENCY_COURSE_SELECT_ERROR');
JText::script('COM_MULTIAGENCY_ALREADY_PRESENT_EDIT_ERROR');
?>

<script type="text/javascript">
Joomla.submitbutton = function( pressbutton )
{
	var a = document.formvalidator.isValid(document.id('adminForm'));
	console.log(a);

	var itemId = parseInt("<?php echo $this->item->id;?>");
	if(itemId)
	{
		Joomla.submitform( pressbutton );
	}
	else
	{
		var promise = validLicence();

		promise.fail(function(response)
		{

		}).done(function(response)
		{
			if (response == null)
			{
				Joomla.submitform( pressbutton );
			}
			else
			{
				/*if (!confirm("<?php echo JText::_('COM_MULTIAGENCY_ALREADY_PRESENT_EDIT_ERROR'); ?>")) {
					return false;
				}*/
				alert("<?php echo JText::_('COM_MULTIAGENCY_ALREADY_PRESENT_EDIT_ERROR'); ?>");
			}
		});
	}
}

function validLicence()
{
	var urlpath = '<?php echo JUri::root();?>index.php?option=com_multiagency&task=licenceform.checkcourse';
	var userId = jQuery("#jform_multiagency_id").val();
	var courseId = jQuery("#jform_course_id").val();
	return jQuery.ajax({
		url: urlpath,
		type: 'post',
		data : {'userId' : userId,'courseId': courseId},
		dataType: 'json',
	});
}
</script>

<div class="licence-edit front-end-edit">
		<?php if (!$canEdit) : ?>
			<h3><?php throw new Exception(JText::_('COM_MULTIAGENCY_ERROR_MESSAGE_NOT_AUTHORISED'), 403); ?></h3>
		<?php else : ?>
		<?php if (!empty($this->item->id)): ?>
			<div class="page-header"><h2 itemprop="name"><?php echo JText::_('COM_MULTIAGENCY_EDIT_ITEM_TITLE_LICENCES'); ?></h2></div>
		<?php else: ?>
			<div class="page-header"><h2 itemprop="name"><?php echo JText::_('COM_MULTIAGENCY_ADD_ITEM_LICENCE'); ?></h2></div>
		<?php endif; ?>
	<div class="row">
		<div class="col-xs-12 col-sm-7 col-md-5">
			<div class="form-cover padding25">
					<form id="adminForm" action="" method="post" class="form-validate form-horizontal" enctype="multipart/form-data">
						<input type="hidden" name="jform[id]" value="<?php echo $this->item->id; ?>" />
						<input type="hidden" name="jform[ordering]" value="<?php echo $this->item->ordering; ?>" />
						<input type="hidden" name="jform[state]" value="<?php echo $this->item->state; ?>" />
						<input type="hidden" name="jform[checked_out]" value="<?php echo $this->item->checked_out; ?>" />
						<input type="hidden" name="jform[checked_out_time]" value="<?php echo $this->item->checked_out_time; ?>" />
						<?php echo $this->form->getInput('created_by'); ?>
						<?php echo $this->form->getInput('modified_by'); ?>
						<?php echo $this->form->renderField('multiagency_id'); ?>
						<?php echo $this->form->renderField('course_id'); ?>
						<?php echo $this->form->renderField('plan_id'); ?>
						<?php echo $this->form->renderField('total_seats'); ?>
						<?php if (!empty($this->item->id)) {  ?>
							<div class="control-group">
								<div class="control-label">
									<?php echo $this->form->getLabel('used_seats'); ?>
								</div>
								<div class="controls">
									<input type="text" class="form-control" disabled value="<?php echo $this->item->used_seats;?>">
								</div>
							</div>
						<?php } ?>

						<?php echo $this->form->renderField('start_date'); ?>
						<?php echo $this->form->renderField('end_date'); ?>
						<?php echo $this->form->renderField('comment'); ?>
						<div class="fltlft" <?php if (!JFactory::getUser()->authorise('core.admin','multiagency')): ?> style="display:none;" <?php endif; ?> >
							<?php echo JHtml::_('sliders.start', 'permissions-sliders-'.$this->item->id, array('useCookie'=>1)); ?>
								<fieldset class="panelform">
									<?php echo $this->form->getLabel('rules'); ?>
									<?php echo $this->form->getInput('rules'); ?>
								</fieldset>
							<?php echo JHtml::_('sliders.end'); ?>
						</div>

						<?php if (!JFactory::getUser()->authorise('core.admin','multiagency')): ?>
							<script type="text/javascript">
								jQuery.noConflict();
								jQuery('.tab-pane select').each(function(){
									var option_selected = jQuery(this).find(':selected');
									var input = document.createElement("input");
									input.setAttribute("type", "hidden");
									input.setAttribute("name", jQuery(this).attr('name'));
									input.setAttribute("value", option_selected.val());
									document.getElementById("form-licence").appendChild(input);
								});
							</script>
						<?php endif; ?>

						<div class="control-group">
							<div class="controls">
								<?php if ($this->canSave): ?>
									<button class="validate btn btn-primary" onclick="Joomla.submitbutton('licenceform.save')"><?php echo JText::_('JSUBMIT'); ?></button>
								<?php endif; ?>

								<a class="btn btn-default" href="<?php echo JRoute::_('index.php?option=com_multiagency&view=licences'); ?>" title="<?php echo JText::_('JCANCEL'); ?>"><?php echo JText::_('JCANCEL'); ?></a>
							</div>
						</div>

						<input type="hidden" name="option" value="com_multiagency"/>
						<input type="hidden" name="task" value="licenceform.save"/>

						<?php echo JHtml::_('form.token'); ?>
					</form>
				<?php endif; ?>
			</div>
		</div>
	</div>
</div>
