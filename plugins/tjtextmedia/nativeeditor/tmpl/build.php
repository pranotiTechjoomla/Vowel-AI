<?php
/**
 * @version    SVN: <svn_id>
 * @package    Com_Tjlms
 * @copyright  Copyright (C) 2005 - 2014. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 * Shika is free software. This version may have been modified pursuant
 * to the GNU General Public License, and as distributed it includes or
 * is derivative of works licensed under the GNU General Public License or
 * other free or open source software licenses.
 */

defined('_JEXEC') or die('Restricted access');
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Language\Text;
JHtml::_('behavior.core');

use Joomla\CMS\Factory;

$reqURI = Uri::root();

// If host have wwww, but Config doesn't.
if (isset($_SERVER['HTTP_HOST']))
{
	if ((substr_count($_SERVER['HTTP_HOST'], "www.") != 0) && (substr_count($reqURI, "www.") == 0))
	{
		$reqURI = str_replace("://", "://www.", $reqURI);
	}
	elseif ((substr_count($_SERVER['HTTP_HOST'], "www.") == 0) && (substr_count($reqURI, "www.") != 0))
	{
		// Host do not have 'www' but Config does
		$reqURI = str_replace("www.", "", $reqURI);
	}
}
?>
<base href="<?php echo Uri::root()?>" >
<script>
var root_url = "<?php echo $reqURI;?>"
</script>
<script type="text/javascript" src="<?php echo Uri::root(true) . '/media/system/js/core.js'?>"></script>
<script type="text/javascript"  src="<?php echo Uri::root(true) . '/media/vendor/tinymce/tinymce.min.js'?>"></script>
<!-- <script type="text/javascript"  src="<?php echo Uri::root(true) . '/media/editors/tinymce/js/tinymce.min.js'?>"></script> -->
<style>
	/* Full-height flex wrapper so toolbar + editor fill the modal */
	#nativeeditor, #tjlmscontainer {
		display: flex;
		flex-direction: column;
		height: 100vh;
	}
	.htmltoolbar {
		flex-shrink: 0;
		position: sticky;
		top: 0;
		z-index: 100;
		width: 100%;
		background: #1b2a3b;
		padding: 8px 14px;
		box-sizing: border-box;
		display: flex;
		align-items: center;
		gap: 6px;
		box-shadow: 0 3px 0 0 #0d1821;
		margin-bottom: 0;
		border-bottom: 3px solid #0d1821;
	}
	.htmltoolbar-title {
		flex: 1;
		font-size: 12px;
		font-weight: 500;
		letter-spacing: 0.4px;
		white-space: nowrap;
		overflow: hidden;
		text-overflow: ellipsis;
	}
	.htmltoolbar .toolbar-divider {
		width: 1px;
		height: 22px;
		background: rgba(255,255,255,0.2);
		margin: 0 2px;
		flex-shrink: 0;
	}
	.htmltoolbar button {
		border-radius: 5px;
		padding: 5px 13px;
		text-transform: uppercase;
		font-size: 11px;
		letter-spacing: 0.5px;
		line-height: 1.5;
		font-weight: 600;
		cursor: pointer;
		white-space: nowrap;
		border: none;
		transition: filter 0.15s;
	}
	.htmltoolbar button:hover { filter: brightness(1.12); }
	.htmltoolbar button.btn-outline {
		background: #0a0b0c !important;
		border: 1px solid rgba(255,255,255,0.45);
		color: #e0e6ed;
		transition: background 0.18s, border-color 0.18s, color 0.18s;
	}
	.htmltoolbar button.btn-outline:hover {
		background: : #0a0b0c !important;
		border-color: #fff;
		color: #fff;
		filter: none;
	}
	/* Editor area fills remaining height; 2px breathing room after toolbar */
	#contentarea {
		flex: 1;
		min-height: 0;
		display: flex;
		flex-direction: column;
		padding-top: 15px;
		background: #f0f0f0;
	}
	/* TinyMCE WYSIWYG wrapper fills the space */
	#contentarea .tox-tinymce {
		flex: 1 !important;
		min-height: 0 !important;
		border: none !important;
	}
	/* Raw textarea (source mode) fills the same space */
	textarea#contentbuilder {
		flex: 1 !important;
		min-height: 0 !important;
		width: 100% !important;
		box-sizing: border-box;
		resize: none;
		padding: 16px 20px;
		font-family: 'Consolas', 'Monaco', 'Courier New', monospace;
		font-size: 13px;
		line-height: 1.7;
		color: #2d3748;
		background: #f7f8fa;
		border: none;
		outline: none;
		tab-size: 2;
	}
</style>
<?php
$html = '';
$input       = Factory::getApplication()->input;
$editor_name = Factory::getUser($vars['creator_id'])->getParam("editor");

if (empty($editor_name))
{
	$conf        = Factory::getConfig();
	$editor_name = $conf->get('editor');
}

$lesson_id   = $input->get('lesson_id', '0', 'INT');
$form_id     = $input->get('form_id', '0', 'STRING');

$media_id = 0;

if ($lesson_id)
{
	if (isset($vars['media_id']))
	{
		$media_id = $vars['media_id'];
	}
}

if (isset($vars['source']))
{
	$html = $vars['source'];

}
?>

<div class="<?php echo COM_TJLMS_WRAPPER_DIV;?>">
<form id="nativeeditor" method="post" >
	<div id="tjlmscontainer">
		<div class="htmltoolbar">
			<span class="htmltoolbar-title">HTML Content Editor</span>
			<button type="button" onclick="save('save')" class="btn btn-small btn-primary">
				<?php echo Text::_("COM_TJLMS_SAVE"); ?>
			</button>
			<button type="button" onclick="save('saveclose')" class="btn btn-small btn-success">
				<?php echo Text::_("COM_TJLMS_SAVE_CLOSE"); ?>
			</button>
			<button type="button" onclick="toggleEditor()" class="btn btn-outline">
				&#8644; <?php echo Text::_("PLG_TINY_BUTTON_TOGGLE_EDITOR"); ?>
			</button>
			<button type="button" onclick="closepopup()" class="btn btn-small btn-secondary">
				<?php echo Text::_("COM_TJLMS_CLOSE"); ?>
			</button>
		</div>
		<div id="contentarea">
			<?php
			if (!$html)
			{
				ob_start();
				include $vars['template'];
				$html = ob_get_contents();
				ob_end_clean();
			}
			?>
			<textarea id="contentbuilder" name="contentbuilder" style="width:100%;"><?php echo htmlspecialchars($html, ENT_COMPAT, 'UTF-8'); ?></textarea>
		   <input type="hidden" id="currentmedia_id" name="currentmedia_id" value="<?php echo $media_id; ?> " />
			<input type="hidden" id="user_id" value="<?php echo $vars['creator_id']; ?>" />
			<input type="hidden" id="lesson_id" value="<?php echo $lesson_id; ?>" />
			<input type="hidden" id="media_id" value="<?php echo $media_id; ?>" />
			<input type="hidden" id="actionToPerform" value="" />
		</div>
	</div>
</form>
</div>
<script type="text/javascript" src="<?php echo Uri::root(true).'/media/vendor/jquery/js/jquery.min.js'?>"></script>

<script type="text/javascript">

	/* Cancel Function to close modal popup */
	function closepopup()
	{
		var myModalEl = document.getElementById('openNativeEditor');
		var modal = bootstrap.Modal.getInstance(myModalEl)
		modal.hide();
	}

	/*  Save , Save and close functionality is done here */
	function save(action) {
		/* Save the action ..Used later in ajax */
		jQuery('#actionToPerform').val(action);

		/* Loading image to be shown during saving functioality is done completely */
		loadingImage();

		/* Get Content - prefer TinyMCE API when available */
		var sHTML = '';
		var tinyEd = (typeof tinymce !== 'undefined') ? tinymce.get('contentbuilder') : null;
		if (tinyEd && !tinyEd.isHidden()) {
			sHTML = tinyEd.getContent();
		} else {
			sHTML = jQuery('textarea[name="contentbuilder"]').val();
		}

		/* Get media id */
		var media_id = jQuery('#currentmedia_id').val();

		/* Save Content */
		jQuery.ajax({
			url: "<?php echo Uri::root();?>"+"index.php?option=com_tjlms&task=callSysPlgin&plgType=tjtextmedia&plgName=<?php echo $vars['plgname'];?>&plgtask=saveHtmlContent",
			type: "POST",
			data: {
				user_id: <?php echo $vars['creator_id'];?>,
				lesson_id: <?php echo $lesson_id;?>,
				media_id: media_id,
				htmlcontent: sHTML
			},
			dataType: "JSON",
			async:false,
			success: function(data) {

				/* pass the media ID to parent window. Used in lesson saving */
				//window.parent.jQuery("input[name=media_id]").val(data);
				window.parent.jQuery("#lesson-format-form_<?php echo $form_id;?> #lesson_format_id").val(data);
				window.parent.jQuery("#lesson-format-form_<?php echo $form_id;?> .tjlms_html_belonging_before_upload").hide().addClass("d-none");
				window.parent.jQuery("#lesson-format-form_<?php echo $form_id;?> .tjlms_html_belonging_after_upload").show().removeClass("d-none");
				window.parent.jQuery("#lesson-format-form_<?php echo $form_id;?> .tjlms_html_lesson_preview iframe").attr('src', root_url+ "index.php?option=com_tjlms&view=lesson&tmpl=component&lesson_id=<?php echo $lesson_id;?>&mode=preview&attempt=1&fs=1");

				var actionToPerform = jQuery('#actionToPerform').val();

				if (actionToPerform == 'saveclose')
				{
					closepopup();
				}
				else
				{
					alert('Saved successfully');
					jQuery("#currentmedia_id").val(data);
				}
				hideImage();

			},
			error: function(jqXHR, textStatus, errorThrown)
			{
				status.setMsg(jqXHR.responseText,'alert-error');
			}
		});
	}

	/* Function to load the loading image. */
	function loadingImage()
	{
		jQuery('<div id="appsloading"></div>')
		.css("background", "rgba(255, 255, 255, .8) url('"+root_url+"components/com_tjlms/assets/images/ajax.gif') 50% 15% no-repeat")
		.css("top", jQuery('#tjlmscontainer').position().top - jQuery(window).scrollTop())
		//.css("left", jQuery('#contentarea').position().left - jQuery(window).scrollLeft())
		.css("width", jQuery('#tjlmscontainer').width())
		.css("height", jQuery('#tjlmscontainer').height())
		.css("position", "fixed")
		.css("z-index", "1000")
		.css("opacity", "0.80")
		.css("-ms-filter", "progid:DXImageTransform.Microsoft.Alpha(Opacity = 80)")
		.css("filter", "alpha(opacity = 80)")
		.appendTo('#tjlmscontainer');
	}

	/* Function to close the loading image. */
	function hideImage()
	{
		jQuery('#appsloading').remove();
	}

	/* Toggle between TinyMCE WYSIWYG and raw textarea */
	function toggleEditor()
	{
		var ed = (typeof tinymce !== 'undefined') ? tinymce.get('contentbuilder') : null;
		if (ed) {
			if (ed.isHidden()) {
				ed.show();
			} else {
				ed.hide();
			}
		}
	}

	/* Initialize TinyMCE directly using the vendor library */
	(function initTinyMCE() {
		if (typeof tinymce === 'undefined') { return; }
		tinymce.init({
			target: document.getElementById('contentbuilder'),
			height: '100%',
			menubar: false,
			promotion: false,
			branding: false,
			resize: false,
			statusbar: true,
			plugins: 'advlist autolink lists link image charmap anchor searchreplace visualblocks code insertdatetime media table wordcount',
			toolbar: 'undo redo | blocks | bold italic underline | forecolor backcolor | alignleft aligncenter alignright alignjustify | bullist numlist outdent indent | link image table | code | removeformat',
			base_url: '<?php echo Uri::root(true); ?>/media/vendor/tinymce',
			suffix: '.min',
		});
	})();

</script>
