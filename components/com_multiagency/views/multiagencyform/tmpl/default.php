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
JHTML::_('behavior.modal');

// Load admin language file
$lang = JFactory::getLanguage();
$lang->load('com_multiagency', JPATH_SITE);
$user    = JFactory::getUser();
$canEdit    = $user->authorise('core.edit', 'com_multiagency');

JHtml::script( JUri::root().'media/com_multiagency/js/multiagency.js' );
?>
<div class="multiagency-edit front-end-edit">
	<?php if (!$canEdit) : ?>
		<h3>
			<?php throw new Exception(JText::_('COM_MULTIAGENCY_ERROR_MESSAGE_NOT_AUTHORISED'), 403); ?>
		</h3>
	<?php else : ?>
	<?php if (!empty($this->item->id)): ?>
	<legend><?php echo JText::sprintf('COM_MULTIAGENCY_EDIT_ITEM_TITLE', ' : ' . $this->item->title); ?></legend>
	<?php else: ?>
	<legend><?php echo JText::_('COM_MULTIAGENCY_ADD_ITEM'); ?></legend>
	<?php endif; ?>
	<div class="clearfix">&nbsp;</div>
	<div class="clearfix">&nbsp;</div>
	<form id="form-multiagency" action="<?php echo JRoute::_('index.php?option=com_multiagency&task=multiagency.save'); ?>" method="post" class="form-validate form-horizontal" enctype="multipart/form-data">
		<input type="hidden" name="jform[ordering]" value="<?php echo $this->item->ordering; ?>" />
		<input type="hidden" name="jform[state]" value="<?php echo $this->item->state; ?>" />
		<input type="hidden" name="jform[checked_out]" value="<?php echo $this->item->checked_out; ?>" />
		<input type="hidden" name="jform[checked_out_time]" value="<?php echo $this->item->checked_out_time; ?>" />
		<?php echo $this->form->getInput('created_by'); ?>
		<?php echo $this->form->getInput('modified_by'); ?>

		<div class="control-group">
			<?php echo $this->form->getLabel('title'); ?>
			<?php echo $this->form->getInput('title'); ?>
		</div>
		<div class="control-group">
			<?php echo $this->form->getLabel('first_name'); ?>
			<?php echo $this->form->getInput('first_name'); ?>
		</div>

		<div class="control-group">
			<?php echo $this->form->getLabel('last_name'); ?>
			<?php echo $this->form->getInput('last_name'); ?>
		</div>
		<?php echo $this->form->renderField('id'); ?>
		<?php echo $this->form->renderField('name'); ?>
		<?php echo $this->form->renderField('phone_no'); ?>
		<?php echo $this->form->renderField('email'); ?>
		<div class="control-group">
			<div class="control-label">
				<?php echo $this->form->getLabel('country_id'); ?>
			</div>
			<div class="controls">
				<?php echo JHtml::_( 'select.genericlist', $this->countryList, 'jform[country_id]', 'class="required chzn-done" required="required" size="1" onchange="comMultiagency.multiagency.generateStoreState(0)"', 'id', 'country', $this->item->country_id, 'jform_country_id'); ?>
			</div>
		</div>
		<?php echo $this->form->renderField('address'); ?>
		<div class="control-group">
			<div class="controls">
				<?php if ($this->canSave): ?>
				<button type="submit" class="validate btn btn-success">
					<?php echo JText::_( 'JSUBMIT'); ?>
				</button>
				<?php endif; ?>
				<a class="btn btn-danger" href="<?php echo JRoute::_('index.php?option=com_multiagency&task=multiagences'); ?>" title="<?php echo JText::_('JCANCEL'); ?>">
					<?php echo JText::_( 'JCANCEL'); ?>
				</a>
			</div>
		</div>
		<input type="hidden" name="option" value="com_multiagency" />
		<input type="hidden" name="task" value="multiagencyform.save" />
		<?php echo JHtml::_( 'form.token'); ?>
	</form>
	<?php endif; ?>
</div>
<script type="text/javascript">
jQuery(document).ready(function() {
	var id = parseInt(<?php echo $this->item->id;?>);

	if (id)
	{
		jQuery('#jform_email').attr('readonly', true);
		jQuery('#jform_name').attr('readonly', true);
		jQuery('#jform_first_name').attr('readonly', true);
		jQuery('#jform_last_name').attr('readonly', true);
	}
});


</script>
