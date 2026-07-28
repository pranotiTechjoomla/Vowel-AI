<?php
/**
 * @package   Tjlms
 * @copyright Copyright (C) 2009 -2010 Techjoomla, Tekdi Web Solutions . All rights reserved.
 * @license   GNU GPLv2 <http://www.gnu.org/licenses/old-licenses/gpl-2.0.html>
 * @link      http://www.com
 */

defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;

$source = $subformat = '';

if (!empty($lesson->sub_format))
{
	$subformat = $lesson->sub_format;
	$subformat_source_options = explode('.', $subformat);
	$source_plugin = $subformat_source_options[0];
	$source_option = $subformat_source_options[1];

	if (!empty($source_option) && $source_plugin == 's3videourl')
	{
		$source = $lesson->source; ?>

		<div class="control-group">
			<div class="control-label"><label title="<?php echo Text::_("COM_TJLMS_SELECTED_VIDEO");?>"><?php echo Text::_("COM_TJLMS_SELECTED_VIDEO");?></label></div>
			<div  class="controls">
				<span><?php echo htmlentities(trim($source));?></span>
				<a class="btn btn-primary" onclick="tjlmsAdmin.lesson.preview('previewContent', <?php echo $lesson_id; ?>);" title="<?php echo Text::_('COM_TJLMS_PREVIEW_LESSON_DESC');?>"><?php echo Text::_('COM_TJLMS_PREVIEW_LESSON');?></a>

				<?php
				$link = Uri::root() . "index.php?option=com_tjlms&view=lesson&tmpl=component&lesson_id=" .  $lesson_id . "&mode=preview&ptype=" .  $lesson->format . "&isAdmin=1";

				echo HTMLHelper::_(
					'bootstrap.renderModal',
					'previewContent' . $lesson_id,
					array(
						'url'        => $link,
						'width'      => '800px',
						'height'     => '300px',
						'modalWidth' => '80',
						'bodyHeight' => '70'
					)
				);?>
			</div>
		</div>
	<?php } ?>
<?php } ?>

<div id="success-message" style="display: none;" class="alert alert-success">
	<?php echo Text::_("PLG_TJVIDEO_S3VIDEOURL_FILE_UPLOAD_SUCCESS");?>
</div>
<div id="loader" style="display: none;">
    <div class="loader-container">
        <div class="loader"></div>
    </div>
</div>
<div class="control-group">
	<div class="control-label">
		<label for="video_file" title="<?php echo Text::_("PLG_TJVIDEO_S3VIDEOURL_INPUT_LABEL");?>">
		<?php echo Text::_("PLG_TJVIDEO_S3VIDEOURL_INPUT_LABEL");?>
		</label>
	</div>
	<div class="controls">
		<input type="file" id="video_file" name="video_file" accept="video/mp4"/>
		<button type="button" class="btn btn-primary" onclick="submitVideoForm();"><?php echo Text::_("PLG_TJVIDEO_S3VIDEOURL_UPLOAD_BUTTON");?></button>
	</div>
</div>

<div class="control-group">
	<div class="control-label">
		<label title="<?php echo Text::_("COM_TJLMS_VIDEO_FORMAT_URL_OPTIONS");?>">
		<?php echo Text::_("COM_TJLMS_VIDEO_FORMAT_URL_OPTIONS");?>
		</label>
	</div>

	<div  class="controls">
		<input type="hidden" id="subformatoption" name="lesson_format[s3videourl][subformatoption]" value="url"/>
		<div id="video_textarea" >
			<textarea id="video_url" class="input-block-level" cols="70" rows="3" placeholder="<?php echo Text::_('PLG_TJVIDEO_S3VIDEOURL_URL_DESC'); ?>"
					name="lesson_format[s3videourl][url]"><?php echo trim($source);?></textarea>
		</div>
	</div>
</div>

<script type="text/javascript">
function validatevideos3videourl(formid,format,subformat,media_id)
{
	var res = {check: 1, message: ""};

	var format_lesson_form = jQuery("#lesson-format-form_" + formid);

	if(media_id == 0)
	{
		var array = jQuery("#lesson_format #" + format + " [data-subformat='s3videourl'] #video_url", format_lesson_form).val().split(",");
		if (!jQuery("#lesson_format #" + format + " [data-subformat='s3videourl'] #video_url", format_lesson_form).val())
		{
			res.check = '0';
			res.message = "<?php echo Text::_('PLG_TJVIDEO_S3VIDEOURL_URL_MISSING');?>";
		}
		else if(!array[1])
		{
			res.check = '0';
			res.message = "<?php echo Text::_('PLG_TJVIDEO_S3VIDEOURL_URL_EXPIRY_MISSING');?>";
		}
	}
	
	return res;
}

function submitVideoForm()
{
	var videoFileInput = document.getElementById('video_file');
    var maxFileSizeMB = 50; // Maximum file size limit in MB

    // Check if a file is selected
    if (videoFileInput.files.length === 0) {
        alert('Please select a file to upload.');
        return;
    }

    // Check file size
    var fileSizeMB = videoFileInput.files[0].size / (1024 * 1024); // File size in MB
    if (fileSizeMB > maxFileSizeMB) {
        alert('File size exceeds the limit of ' + maxFileSizeMB + ' MB.');
        return;
    }

	var formData = new FormData();
	formData.append('video_file', document.getElementById('video_file').files[0]);
	formData.append('lesson_id', '<?php echo $lesson_id; ?>');
	formData.append('mod_id', '<?php echo $mod_id; ?>');
	document.getElementById('loader').style.display = 'block';
	
	jQuery.ajax({
		url: '<?php echo JUri::base(); ?>index.php?option=com_tjlms&task=lesson.uploadVideo',
		type: 'POST',
		data: formData,
		processData: false,
		contentType: false,
		success: function(response) {

			document.getElementById('loader').style.display = 'none';
			var successMessage = document.getElementById('success-message');
            successMessage.style.display = 'block';

			// var url = new URL(response);
            // var relativePath = url.pathname.substring(1);
            // document.getElementById('video_url').value = relativePath + ',10';

			var url = new URL(response);
			var relativePath = url.pathname.substring(1);

			var videoUrlTextareaElement = document.querySelector('textarea[name="lesson_format[s3videourl][url]"]');
			if (videoUrlTextareaElement) {
				videoUrlTextareaElement.value = relativePath + ',10';

				if ("createEvent" in document) {
					var evt = document.createEvent("HTMLEvents");
					evt.initEvent("change", false, true);
					videoUrlTextareaElement.dispatchEvent(evt);
				} else {
					videoUrlTextareaElement.fireEvent("onchange");
				}
			} else {
				console.error('Textarea with name "lesson_format[s3videourl][url]" not found.');
			}
		},
		error: function() {
			document.getElementById('loader').style.display = 'none';
			alert('Failed to upload file.');
		}
	});
}
</script>
<style>

	/* CSS for loader */
.loader-container {
    display: flex;
    align-items: center;
    justify-content: center;
    flex-direction: column;
    height: 100%;
}

.loader {
    border: 4px solid rgba(0, 0, 0, 0.3);
    border-radius: 50%;
    border-top: 4px solid #3498db;
    width: 50px;
    height: 50px;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}

.loader-text {
    margin-top: 10px;
}

</style>