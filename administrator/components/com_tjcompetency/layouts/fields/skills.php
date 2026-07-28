<?php
defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Utilities\ArrayHelper;

extract($displayData);

if (!$readonly)
{
	HTMLHelper::_('script', 'jui/fielduser.min.js', ['version' => 'auto', 'relative' => true]);
}

$uri = new Uri('index.php?option=com_tjcompetency&view=skills&layout=modal&tmpl=component&required=0&field=' . $id);

if ($required)
{
	$uri->setVar('required', 1);
}

if ($this->escape($skillName) === JText::_('COM_COMPETENCY_COMPETENCY_SKILLCONTENTMAP_FORM_SELECT_SKILL'))
{
	$skillName = '';
}

$inputAttributes = [
	'type' => 'text',
	'id' => $id,
	'class' => 'field-user-input-name',
	'value' => $this->escape($skillName),
	'readonly' => 'readonly'
];

if ($class)
{
	$inputAttributes['class'] .= ' ' . $class;
}

if ($size)
{
	$inputAttributes['size'] = (int) $size;
}

if ($required)
{
	$inputAttributes['required'] = 'required';
}

if (!$readonly)
{
	$inputAttributes['placeholder'] = JText::_('COM_COMPETENCY_COMPETENCY_SKILLCONTENTMAP_FORM_SELECT_SKILL');
}

$modalId = 'skillModal_' . $id;
?>

<div class="field-user-wrapper">
	<div class="input-append">
		<input <?php echo ArrayHelper::toString($inputAttributes); ?> />
		<?php if (!$readonly) : ?>
			<button type="button"
					class="btn btn-primary  skills-select"
					title="<?php echo JText::_('COM_COMPETENCY_COMPETENCY_SKILLCONTENTMAP_FORM_SELECT_SKILL'); ?>"
					aria-label="<?php echo JText::_('COM_COMPETENCY_COMPETENCY_SKILLCONTENTMAP_FORM_SELECT_SKILL'); ?>"
					data-bs-toggle="modal"
					data-bs-target="#<?php echo $modalId; ?>">
				<span class="icon-star" aria-hidden="true"></span>
			</button>
		<?php endif; ?>
	</div>

	<?php if (!$readonly) : ?>
		<input type="hidden"
			   id="<?php echo $id; ?>"
			   name="<?php echo $name; ?>"
			   value="<?php echo (int) $value; ?>"
			   class="field-user-input<?php echo $class ? ' ' . $class : ''; ?>"
			   data-onchange="<?php echo $this->escape($onchange); ?>" />
	<?php endif; ?>
</div>

<?php if (!$readonly) : ?>
	<div class="modal fade" id="<?php echo $modalId; ?>" tabindex="-1" aria-labelledby="<?php echo $modalId; ?>Label" aria-hidden="true">
		<div class="modal-dialog modal-xl modal-dialog-scrollable">
			<div class="modal-content">
				<div class="modal-header">
					<h5 class="modal-title" id="<?php echo $modalId; ?>Label">
						<?php echo JText::_('COM_COMPETENCY_COMPETENCY_SKILLCONTENTMAP_FORM_SELECT_SKILL'); ?>
					</h5>
					<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php echo JText::_('JCLOSE'); ?>"></button>
				</div>
				<div class="modal-body p-0">
					<iframe id="<?php echo $modalId; ?>Iframe" src="<?php echo (string) $uri; ?>" width="100%" height="500px" frameborder="0"></iframe>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
						<?php echo JText::_('JCLOSE'); ?>
					</button>
				</div>
			</div>
		</div>
	</div>
<?php endif; ?>

<?php if (!$readonly) : ?>
<script>
document.addEventListener('DOMContentLoaded', function () {
	// Optional additional JS if needed to reload iframe or reset src on open
	document.querySelectorAll('.skills-select').forEach(function (btn) {
		btn.addEventListener('click', function () {
			var modalId = this.getAttribute('data-bs-target').substring(1);
			var iframe = document.getElementById(modalId + 'Iframe');
		});
	});
});

window.jSelectSkill_<?php echo $this->escape($id); ?> = function (id, title) {
	// Set the selected skill name in the text input
	document.getElementById('<?php echo $this->escape($id); ?>').value = title;

	// Set the selected skill ID in the hidden input
	var hiddenInput = document.querySelector('input[name="<?php echo $this->escape($name); ?>"]');
	if (hiddenInput) {
		hiddenInput.value = id;

		// Trigger onchange event if data-onchange attribute is present
		var onChange = hiddenInput.getAttribute('data-onchange');
		if (onChange) {
			try {
				eval(onChange);
			} catch (e) {
				console.error('Error in onchange event: ' + e);
			}
		}
	}

	// Close the modal
	var modalEl = document.getElementById('<?php echo $modalId; ?>');
	if (modalEl) {
		var modalInstance = bootstrap.Modal.getInstance(modalEl);
		if (modalInstance) {
			modalInstance.hide();
		}
	}
};
</script>
<?php endif; ?>
