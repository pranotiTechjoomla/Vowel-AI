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

<div class="<?php echo $renderClass; ?> list-group un-list-group">
<?php if ($showLabel == 1) : ?>
<!--
	<div class="field-label <?php echo $labelClass; ?>"><?php echo htmlentities($label, ENT_QUOTES | ENT_IGNORE, 'UTF-8'); ?> </div>
-->
<?php endif; ?>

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

		<div class="col-xs-12 col-md-6 p-0 mb-15">
			<div class="col-xs-6 col-sm-2 text-center p-0">
				<img src="<?php echo $v->{$fieldValueNames[0]};?>" class="img-circle" width="65"/>
				<?php
					unset($v->{$fieldValueNames[0]});
				?>
			</div>
			<div class="col-xs-6 col-sm-10">
				<h3 class="mb-0 mt-0 p-0 font-600 fs-15 text-darkgrey">
					<?php echo $v->{$fieldValueNames[1]};?>
					<?php
					unset($v->{$fieldValueNames[1]});
					?>	
				</h3>
				<div class="fs-12 mb-10">
					<?php echo $v->{$fieldValueNames[2]};?>
					<?php
					unset($v->{$fieldValueNames[2]});
					?>
				</div>
				<div class="fs-12 d-flex">
					<i class="text-blue fa fa-quote-left"></i>
					<span class="pl-5">
						<?php echo $v->{$fieldValueNames[3]};?>
						<?php
						unset($v->{$fieldValueNames[3]});
						?>
						<i class="text-blue fa fa-quote-right pl-5"></i>
					</span>
					
				</div>
			</div>
		</div>

		<?php
		foreach ($v as $extraValues)
		{
			echo $extraValues;
		}
		?>
		
	<?php
	}
}
?>
</div>
