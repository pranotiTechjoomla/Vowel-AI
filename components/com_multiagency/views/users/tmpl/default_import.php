<?php
/**
 * @version     1.0.0
 * @package     com_tjlms
 * @copyright   Copyright (C) 2014. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      TechJoomla <extensions@techjoomla.com> - http://www.techjoomla.com
 */

// no direct access
defined('_JEXEC') or die;

JHtml::script(JUri::root().'media/com_multiagency/js/user.js');
$jinput = JFactory::getApplication()->input;
$view = $jinput->get('view', '', 'string');

if ($view == 'users')
{
	$filepath = JUri::root() . 'media/com_multiagency/csv/SampleFormat.csv';
}
else
{
	$filepath = JUri::root() . 'media/com_multiagency/csv/SampleFormat.csv';
}
?>
<script type="text/javascript">
	function closePopup()
	{
		window.location.reload();
	}
</script>
<div id="tjlms_import-csv" class="tjlms-wrapper row-fluid">
	<div id="import" style="width:80%" class="modal hide fade form-horizontal"  tabindex="-1" role="dialog" aria-labelledby="myModalLabel" aria-hidden="true" style="display: none;">
		<div class="modal-header">
			<button type="button" class="close" data-dismiss="modal" aria-hidden="true" onclick="closePopup();">×</button>
			<h3 id="myModalLabel"><?php echo JText::_("COM_MULTIAGENCY_ENROLLMENT_CSV_UPLOAD_FILE");?></h3>
		</div>
		<div class="control-group csv-import-user-select" >
		<div class="control-label  tjlmscenter">
			<input id="notify_user_import" type="checkbox" name="notify_user_import" checked="checked">
						<?php echo JText::_('COM_MULTIAGENCY_NOTIFY_ASSIGN_USER'); ?>
		</div>
				<div class="control-label tjlmscenter"><?php echo JText::_("COM_MULTIAGENCY_ENROLLMENT_CSV_SELECT_FILE");?></div>
				<div class="controls">
					<div class="fileupload fileupload-new pull-left" data-provides="fileupload">
						<div class="input-append">
							<div class="uneditable-input span4">
								<span class="fileupload-preview">
									<?php echo JText::_("COM_MULTIAGENCY_ENROLLMENT_CSV_IMPORT_FILE");?>
								</span>
							</div>
							<span class="btn btn-file">
								<span class="fileupload-new"><?php echo JText::_("COM_MULTIAGENCY_BROWSE");?></span>
								<input type="file" id="tjlms-csv-upload" name="question-csv-upload" onchange="validate_import(this,'1')">
							</span>
						</div>
					</div>
					<div style="clear:both"></div>
				</div>
			</div>
			<hr class="hr hr-condensed">
			<div class="help-block center">
				<?php
					$link = '<a href="' . $filepath . '">' . JText::_("COM_MULTIAGENCY_ENROLLMENT_CSV_SAMPLE") . '</a>';
				echo JText::sprintf('COM_MULTIAGENCY_ENROLLMENT_CSVHELP', $link);
				?>
			</div>
			<hr class="hr hr-condensed">
		</div>
	</div>

<?php

