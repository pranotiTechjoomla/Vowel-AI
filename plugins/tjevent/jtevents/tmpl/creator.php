<?php
/**
 * @package    Tjlms
 * @copyright  Copyright (C) 2005 - 2018. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 * Shika is free software. This version may have been modified pursuant
 * to the GNU General Public License, and as distributed it includes or
 * is derivative of works licensed under the GNU General Public License or
 * other free or open source software licenses.
 */

defined('_JEXEC') or die('Restricted access');
use Joomla\CMS\Language\Text;
// use Joomla\CMS\Html\Html;

$subformat = !empty($lesson->sub_format)?$lesson->sub_format:'';
$eventid = '';
$i = 0;
$lessonParams = '';

if (!empty($subformat))
{
	$subformat_source_options = explode('.', $subformat);
	$source_plugin = $subformat_source_options[0];
	$source_option = $subformat_source_options[1];

	if (!empty($source_option) && $source_plugin == 'jtevents')
	{
		$eventid = $lesson->source;
		//$lessonParams = !empty($lesson->params)?json_decode($lesson->params, true):'';

		if (!empty($lesson->params) && is_string($lesson->params)) {
        $lessonParams = json_decode($lesson->params, true);
		} else {
			$lessonParams = $lesson->params; // If params is already an array, assign it directly
		}
	}
}
?>

<script>
var event_id = "<?php echo $eventid;?>";
var lessonParams = '<?php echo json_encode($lessonParams);?>';
</script>

<div class="control-group">
	<label class="control-label" title="<?php echo Text::_("PLG_TJEVENT_JTEVENT_EVENT_LBL_TITLE"); ?>">
		<?php echo Text::_("PLG_TJEVENT_JTEVENT_EVENT_LBL"); ?>
	</label>
	<div class="controls">
		<?php
		if (!empty($source_option) && $source_plugin == 'jtevents')
		{
			$jtEventHelper = new JteventHelper;
			$firstOption = $jtEventHelper->getEventColumn($eventid, array('title','online_events','id'));

			if($firstOption->online_events){
				$eventlist = array_merge(array($firstOption), (array)$eventlist);
			}else{
				$finalEvents = array();
				$key = 0;
				foreach($eventlist as $key=>$event){
					if(!$event->online_events){
						break;
					}
				}
				array_splice( $eventlist, $key, 0, array($firstOption) );
			}
		}
		else
		{
			$options[] = JHTML::_('select.option', 0, Text::_('PLG_TJEVENT_SELECT_EVENTS'));
	 	}

	// $onlineAdded = $offlineAdded = false;
	// $options = [];

	// foreach ($eventlist as $event)
	// {
	// 	if (!$onlineAdded && $event->online_events)
	// 	{
	// 		$onlineAdded = true;
	// 		$options[] = '<optgroup label="' . JText::_('PLG_TJEVENT_JTEVENT_ONLINE_EVENTS') . '">';
	// 	}

	// 	if (!$offlineAdded && !$event->online_events)
	// 	{
	// 		if ($onlineAdded) {
	// 			$options[] = '</optgroup>'; // Close online group if it was opened
	// 		}

	// 		$offlineAdded = true;
	// 		$options[] = '<optgroup label="' . JText::_('PLG_TJEVENT_JTEVENT_OFFLINE_EVENTS') . '">';
	// 	}

	// 	$options[] = JHTML::_('select.option', $event->id, $event->title);
	// }

	// if ($offlineAdded || $onlineAdded)
	// {
	// 	$options[] = '</optgroup>'; // Close the last open optgroup
	// }

	// 	$onlineAdded = $offlineAdded = false;
	// 	foreach ($eventlist as $event)
	// 	{
	// 		if(!$onlineAdded && $event->online_events){
	// 			$onlineAdded = true;
	// 			//$options[] = JHTML::_('select.optgroup', '-- '.Text::_('PLG_TJEVENT_JTEVENT_ONLINE_EVENTS').' --');
	// 		}
	// 		if(!$offlineAdded && !$event->online_events){
	// 			if($onlineAdded){
	// 				$options[] = JHTML::_('select.optgroup', '-- '.Text::_('PLG_TJEVENT_JTEVENT_ONLINE_EVENTS').' --');
	// 			}
	// 			$offlineAdded = true;
	// 			$options[] = JHTML::_('select.optgroup', '-- '.Text::_('PLG_TJEVENT_JTEVENT_OFFLINE_EVENTS').' --');
	// 		}
	// 		$options[] = JHTML::_('select.option', $event->id, $event->title);
	// 	}
	// 	if($onlineAdded && !$offlineAdded){
	// 		//$options[] = JHTML::_('select.optgroup', '-- '.Text::_('PLG_TJEVENT_JTEVENT_ONLINE_EVENTS').' --');
	// 	}
	// 	if($offlineAdded){
	// 		$options[] = JHTML::_('select.optgroup', '-- '.Text::_('PLG_TJEVENT_JTEVENT_OFFLINE_EVENTS').' --');
	// 	}
	// 	echo JHTML::_('select.genericlist', $options, 'lesson_format[jtevents][event]', 'class = "inputbox required"', 'value', 'text', $eventid); 
	
	// $onlineAdded = $offlineAdded = false;
	// $options = [];

	// // Build options array
	// foreach ($eventlist as $event)
	// {
	// 	if (!$onlineAdded && $event->online_events)
	// 	{
	// 		$onlineAdded = true;
	// 		$options[] = [
	// 			'optiongroup' => true,
	// 			'text'        => Text::_('PLG_TJEVENT_JTEVENT_ONLINE_EVENTS')
	// 		];
	// 	}

	// 	if (!$offlineAdded && !$event->online_events)
	// 	{
	// 		if ($onlineAdded) {
	// 			$options[] = ['optiongroup' => false]; // Close previous optgroup
	// 		}

	// 		$offlineAdded = true;
	// 		$options[] = [
	// 			'optiongroup' => true,
	// 			'text'        => Text::_('PLG_TJEVENT_JTEVENT_OFFLINE_EVENTS')
	// 		];
	// 	}

	// 	$options[] = [
	// 		'value' => $event->id,
	// 		'text'  => $event->title
	// 	];
	// }

	// // Close final optgroup if any were opened
	// if ($onlineAdded || $offlineAdded)
	// {
	// 	$options[] = ['optiongroup' => false];
	// }
	
	// Render the select field
	// echo JHTML::select(
	// 	'genericlist',
	// 	$options,
	// 	'lesson_format[jtevents][event]',
	// 	[
	// 		'list.attr'   => 'class="inputbox required"',
	// 		'list.select' => $eventid
	// 	],
	// 	'value',
	// 	'text'
	// );

	//echo JHTML::_('select.genericlist', $options, 'lesson_format[jtevents][event]', 'class = "inputbox required"', 'value', 'text', $eventid); 

		echo '<select name="lesson_format[jtevents][event]" class="inputbox required">';

		$onlineAdded  = false;
		$offlineAdded = false;

		foreach ($eventlist as $event)
		{
			if (!$onlineAdded && $event->online_events)
			{
				$onlineAdded = true;
				echo '<optgroup label="' . Text::_('PLG_TJEVENT_JTEVENT_ONLINE_EVENTS') . '">';
			}

			if (!$offlineAdded && !$event->online_events)
			{
				if ($onlineAdded) {
					echo '</optgroup>';
				}

				$offlineAdded = true;
				echo '<optgroup label="' . Text::_('PLG_TJEVENT_JTEVENT_OFFLINE_EVENTS') . '">';
			}

			$selected = ($eventid == $event->id) ? ' selected="selected"' : '';
			echo '<option value="' . $event->id . '"' . $selected . '>' . htmlspecialchars($event->title, ENT_QUOTES, 'UTF-8') . '</option>';
		}

		// Close final optgroup
		if ($onlineAdded || $offlineAdded)
		{
			echo '</optgroup>';
		}

		echo '</select>';


	?>

	 	<input type="hidden" id="subformatoption" name="lesson_format[jtevents][subformatoption]" value="event"/>
		<input type="hidden" id="coursedeatail" name="coursedeatail[jtevents][subformatoption]" value="<?php echo $courseDetail->type; ?>"/>
		<input type="hidden" id="jtevents_params" name="lesson_format[jtevents][params]" value=""/>
	</div><!--controls-->
</div><!--control-group-->

<!-- 	<div id="eventdiv" class="eventdiv<?php // echo $lesson->lesson_id;?>">
		<div id="type_result">
			<div class="control-group">
				<label class="control-label" title="<?php //echo JText::_('PLG_TJEVENT_JTEVENT_PRICE_TITLE'); ?>">
					<?php //echo JText::_('PLG_TJEVENT_JTEVENT_PRICE'); ?>
				</label>
				<div class="controls">
					<fieldset id="myEdit_<?php //echo $lesson->lesson_id;?>" class="radio btn-group">
						<label for="myEdit0" class="btn tickettype label_item" checked="checked">
						<input type="radio" id="myEdit0" value="1" name="myEdit" class="" ><?php //echo JText::_('PLG_TJEVENT_YES'); ?></label>
							<label for="myEdit1" class="btn tickettype">
								<input type="radio" id="myEdit1" value="0" name="myEdit" ><?php //echo JText::_('PLG_TJEVENT_NO'); ?> -->
				<!-- 			</label>
					</fieldset>
				</div>
			</div>
		</div>
		<div class="control-group">
			<div id="eventInfo" name="eventInfo">
				<table class='table table-striped'>
				<thead>
					<tr> -->
					<!-- <td><?php// echo JText::_('PLG_TJEVENT_SELECT'); ?></td> -->
					<!-- <td><?php// echo JText::_('PLG_TJEVENT_TITLE'); ?></td> -->
					<!-- <td><?php //echo JText::_('PLG_TJEVENT_PRICE'); ?></td> -->
					<!-- </tr> -->
				<!-- </thead>
				<tbody>
				</tbody> -->
				<!-- </table> -->
			<!-- </div> -->
		<!-- </div> -->
	<!-- </div> -->

<script type="text/javascript">

/* Function to load the loading image. */
function validateeventjtevents(formid,format,subformat,media_id)
{
	var res = {check: 1, message: "PLG_TJEVENT_JTEVENT_VAL_PASSES"};
	var format_lesson_form = jQuery("#lesson-format-form_"+ formid);
	var eventid = jQuery("#lesson_formatjteventsevent", format_lesson_form).val();

	if (eventid == '' || eventid == 0)
	{
		res.check = '0';
		res.message = "<?php echo Text::_('PLG_TJEVENT_JTEVENTS_EVENT_VALIDATION');?>";
	}
	else
	{
		jQuery("input[type='radio'][name='myEdit']:checked");
	}

	return res;
}
</script>
<style>
#eventdiv{
display: none;
}
</style>
