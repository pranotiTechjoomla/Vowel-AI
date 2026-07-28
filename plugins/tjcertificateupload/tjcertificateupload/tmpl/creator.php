<?php
/**
 * @package    Tjlms
 * @copyright  Copyright (C) 2009 - 2026 Techjoomla. All rights reserved.
 * @license    GNU GPLv2 <http://www.gnu.org/licenses/old-licenses/gpl-2.0.html>
 *
 * Admin lesson-creator template for the Certificate Upload lesson type.
 */
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Language\Text;

extract($vars);

$saved_config   = (!empty($lesson->source)) ? json_decode($lesson->source, true) : array();
$accepted_types = isset($saved_config['accepted_file_types'])  ? (array) $saved_config['accepted_file_types']  : array('pdf', 'jpg', 'png');
$max_size       = isset($saved_config['max_file_size'])        ? (int) $saved_config['max_file_size']          : 10;
$instructions   = isset($saved_config['instructions'])         ? htmlspecialchars($saved_config['instructions'], ENT_QUOTES) : '';

$params_json = json_encode(array(
	'accepted_file_types' => $accepted_types,
	'max_file_size'       => $max_size,
	'instructions'        => isset($saved_config['instructions']) ? $saved_config['instructions'] : '',
));

$all_types = array('pdf', 'jpg', 'png');
?>

<div class="tjcertupload-creator">

	<!-- Accepted File Types -->
	<div class="control-group">
		<div class="control-label">
			<label><?php echo Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_ACCEPTED_TYPES_LABEL'); ?></label>
		</div>
		<div class="controls">
			<?php foreach ($all_types as $type) : ?>
				<label class="checkbox inline">
					<input type="checkbox"
						name="lesson_format[<?php echo $plugin_name; ?>][accepted_file_types][]"
						value="<?php echo $type; ?>"
						<?php echo in_array($type, $accepted_types) ? 'checked="checked"' : ''; ?>
					/> <?php echo strtoupper($type); ?>
				</label>
				&nbsp;
			<?php endforeach; ?>
			<p class="help-block"><?php echo Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_ACCEPTED_TYPES_DESC'); ?></p>
		</div>
	</div>

	<!-- Max File Size -->
	<div class="control-group">
		<div class="control-label">
			<label for="cert_max_file_size">
				<?php echo Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_MAX_FILE_SIZE_LABEL'); ?>
			</label>
		</div>
		<div class="controls">
			<div class="input-append">
				<input type="number"
					id="cert_max_file_size"
					name="lesson_format[<?php echo $plugin_name; ?>][max_file_size]"
					value="<?php echo $max_size; ?>"
					min="1" max="200"
					class="input-small"
				/>
				<span class="add-on" style="height: 40px !important;">MB</span>
			</div>
			<p class="help-block"><?php echo Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_MAX_FILE_SIZE_DESC'); ?></p>
		</div>
	</div>

	<!-- Instructions to Learner -->
	<div class="control-group">
		<div class="control-label">
			<label for="cert_instructions">
				<?php echo Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_INSTRUCTIONS_LABEL'); ?>
			</label>
		</div>
		<div class="controls">
			<textarea
				id="cert_instructions"
				name="lesson_format[<?php echo $plugin_name; ?>][instructions]"
				class="input-block-level"
				rows="5"
			><?php echo $instructions; ?></textarea>
			<p class="help-block"><?php echo Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_INSTRUCTIONS_DESC'); ?></p>
		</div>
	</div>

	<input type="hidden"
		name="lesson_format[<?php echo $plugin_name; ?>][subformatoption]"
		value="upload"
	/>

	<input type="hidden"
		id="cert_upload_json"
		name="lesson_format[<?php echo $plugin_name; ?>][upload]"
		value="<?php echo htmlspecialchars($params_json, ENT_QUOTES); ?>"
	/>

	<?php if ($lesson_id && !empty($saved_config)) : ?>
	<div class="alert alert-info">
		<strong><?php echo Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_EXISTING_CONFIG'); ?></strong>
		<?php echo Text::sprintf(
			'PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_EXISTING_CONFIG_DESC',
			strtoupper(implode(', ', $accepted_types)),
			$max_size
		); ?>
	</div>
	<?php endif; ?>

</div>

<script type="text/javascript">
function tjCertUploadSyncParams() {
	var $ = techjoomla.jQuery;
	var types = [];
	$('[name="lesson_format[tjcertificateupload][accepted_file_types][]"]:checked').each(function () {
		types.push($(this).val());
	});
	var cfg = {
		accepted_file_types : types,
		max_file_size        : parseInt($('[name="lesson_format[tjcertificateupload][max_file_size]"]').val(), 10) || 10,
		instructions         : $('[name="lesson_format[tjcertificateupload][instructions]"]').val()
	};
	$('#cert_upload_json').val(JSON.stringify(cfg));
}

techjoomla.jQuery(document).on(
	'change input',
	'[name="lesson_format[tjcertificateupload][accepted_file_types][]"],' +
	'[name="lesson_format[tjcertificateupload][max_file_size]"],' +
	'[name="lesson_format[tjcertificateupload][instructions]"]',
	tjCertUploadSyncParams
);

techjoomla.jQuery(document).ready(tjCertUploadSyncParams);

function validatecertificateuploadtjcertificateupload(formid, format, subformat, media_id)
{
	var $ = techjoomla.jQuery;
	var checked = $("[name='lesson_format[tjcertificateupload][accepted_file_types][]']:checked").length;

	if (checked === 0)
	{
		return {
			check   : 0,
			message : "<?php echo Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_ERR_NO_FILE_TYPES'); ?>"
		};
	}

	return {check: 1, message: "<?php echo Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_VAL_PASSES'); ?>"};
}
</script>
