<?php
/**
 * @package    Shika
 * @author     Techjoomla | <extensions@techjoomla.com>
 * @copyright  Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 *
 * Read-only "Lesson Format" tab content for an aiscorm-format lesson - unlike nativescorm's
 * tmpl/creator.php, there is no file input here: AI Scorm lessons are only ever created via the
 * one-click flow, never re-uploaded through this tab. Included by
 * PlgTjaiscormAiscorm::onGetSubFormat_aiscormContentHTML() with $lesson, $lesson_id, $scormLesson
 * already in scope.
 */
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;

$path     = '';
$filename = Text::_('COM_TJLMS_AISCORM_NO_PACKAGE');

if (!empty($lesson->media_id))
{
	$path     = Uri::root() . 'administrator/index.php?option=com_tjlms&task=lesson.downloadMedia&mid=' . $lesson->media_id;
	$filename = !empty($lesson->org_filename) ? $lesson->org_filename : 'Archive.zip';
}
?>

<div class="control-group">
	<div class="control-label">
		<label title="<?php echo Text::_('COM_TJLMS_AISCORM_UPLOADED_FORMAT_FILE'); ?>"><?php echo Text::_('COM_TJLMS_AISCORM_UPLOADED_FORMAT_FILE'); ?></label>
	</div>
	<div class="controls">
		<div class="uneditable-input">
			<?php echo htmlspecialchars($filename); ?>
		</div>

		<?php if ($path) : ?>
			<a class="btn" target="_blank" href="<?php echo $path; ?>">
				<span><?php echo Text::_('COM_TJLMS_AISCORM_DOWNLOAD'); ?></span>
			</a>
			<a id="previewbtn_aiscorm_<?php echo (int) $lesson_id; ?>" class="btn btn-primary"
				onclick="tjlmsAdmin.lesson.preview('previewContent', <?php echo (int) $lesson_id; ?>);">
				<span><?php echo Text::_('COM_TJLMS_AISCORM_PREVIEW'); ?></span>
			</a>
			<?php
				$link = Uri::root() . 'index.php?option=com_tjlms&view=lesson&tmpl=component&lesson_id=' . (int) $lesson_id
					. '&mode=preview&ptype=' . $lesson->format . '&isAdmin=1';

				echo HTMLHelper::_(
					'bootstrap.renderModal',
					'previewContent' . $lesson_id,
					array(
						'url'        => $link,
						'width'      => '800px',
						'height'     => '300px',
						'modalWidth' => '80',
						'bodyHeight' => '70',
					)
				);
			?>
		<?php endif; ?>
	</div>
</div>

<div class="alert alert-info"><?php echo Text::_('COM_TJLMS_AISCORM_NO_REUPLOAD_MSG'); ?></div>

<script type="text/javascript">
	/* AI Scorm lessons have nothing to validate on this tab - no file is uploaded here. */
	function validateaiscormaiscorm(formid, format, subformat, media_id)
	{
		return {check: 1, message: ''};
	}

	jQuery(document).ready(function ()
	{
		jQuery('#previewbtn_aiscorm_<?php echo (int) $lesson_id; ?>').on('click', function ()
		{
			jQuery('#previewContent<?php echo (int) $lesson_id; ?> .modal-dialog').addClass('modal-fullscreen');
			jQuery('#previewContent<?php echo (int) $lesson_id; ?> .modal-header').css('display', 'none');
		});
	});
</script>
