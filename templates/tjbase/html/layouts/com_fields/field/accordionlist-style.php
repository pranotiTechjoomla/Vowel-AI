<?php
/**
 * @package     Joomla.Site
 * @subpackage  com_fields
 *
 * @copyright   Copyright (C) 2005 - 2019 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die();

if (! key_exists('field', $displayData))
{
	return;
}

$field = $displayData['field'];
$label = JText::_($field->label);
$value = $field->value;
$showLabel = $field->params->get('showlabel');
$labelClass = $field->params->get('label_render_class');
$renderClass = $field->params->get('render_class');
if ($value == '')
{
	return;
}
?>

<div class="<?php echo $renderClass; ?>">
	<div class="panel-group un-accordion custom-fields-unaccordion mb-0"
		id="accordion_<?php echo $field->id; ?>" role="tablist"
		aria-multiselectable="true">
<?php

$FieldValue = json_decode($field->rawvalue);
$fiedArray = $field->fieldparams->toArray();
$totalFields = count($fiedArray['fields']);

if ($totalFields)
{
	// Build the array of the firled types
	$fieldValueNames = array();
	$fieldValues = array_values(get_object_vars($FieldValue));

	foreach ($fiedArray['fields'] as $value)
	{
		array_push($fieldValueNames, $value['fieldname']);
	}

	foreach ($fieldValues as $k => $v)
	{
		?>
	<div class="panel panel-default" id="accordion_<?php echo $field->id; ?>_<?php echo $k;?>_panel">
			<div class="panel-heading" id="#accordion_<?php echo $field->id; ?>_<?php echo $k;?>" role="tab">
				<h5 class="panel-title accordion-toggle">
					<a class="collapsed" role="button" data-toggle="collapse"
						data-parent="#accordion_<?php echo $field->id; ?>"
						href="#accordion_<?php echo $field->id; ?>_<?php echo $k;?>" aria-expanded="false"
						aria-controls="accordion_<?php echo $field->id; ?>_<?php echo $k;?>">
				<?php echo $v->{$fieldValueNames[0]};?>
					</a>
				</h5>
			</div>
		
		<?php
		unset($v->{$fieldValueNames[0]});
		?>
		<div class="panel-collapse collapse" id="accordion_<?php echo $field->id; ?>_<?php echo $k;?>"
				role="tabpanel" aria-labelledby="accordion_<?php echo $field->id; ?>_<?php echo $k;?>">
				<div class="panel-body p-10">
				<?php
		foreach ($v as $extraValues)
		{
			echo $extraValues;
		}
		?>
			</div>
			</div>
		</div>

<?php
	}
}
?>
</div>
</div>
<!--
<script>
jQuery(document).ready(function(){
	jQuery('.un-accordion .collapse').on('shown.bs.collapse', function(){
		jQuery(this).parent().find(".fa-angle-down").removeClass("fa-angle-down").addClass("fa-angle-up");
	}).on('hidden.bs.collapse', function(){
		jQuery(this).parent().find(".fa-angle-up").removeClass("fa-angle-up").addClass("fa-angle-down");
	});
	jQuery('#accordion_<?php echo $field->id; ?>_0').addClass('in');
});
</script>-->

<script>
jQuery(document).ready(function(){
	jQuery('.custom-fields-unaccordion .panel-collapse').on('show.bs.collapse', function () {
		jQuery(this).siblings('.panel-heading').addClass('active');
  });
  jQuery('.custom-fields-unaccordion .panel-collapse').on('hide.bs.collapse', function () {
    jQuery(this).siblings('.panel-heading').removeClass('active');
  });
  jQuery('#accordion_<?php echo $field->id; ?>_0').addClass('in');
  jQuery('#accordion_<?php echo $field->id; ?>_0_panel .panel-heading').addClass('active');
});
</script>

