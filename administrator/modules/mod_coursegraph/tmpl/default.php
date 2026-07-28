<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  mod_version
 *
 * @copyright   Copyright (C) 2005 - 2016 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

$assetsUrl = Juri::base() . '/modules/mod_coursegraph/assets';
$doc = JFactory::getDocument();
JHtml::_('jquery.framework');
$doc->addScript($assetsUrl . "/highcharts.js");
$doc->addScript($assetsUrl . "/highcharts-3d.js");
//$doc->addScript($assetsUrl . "/exporting.js");
$height = $params->get('height', '450px');
if (empty($data))
{
	echo JText::_('MOD_CUSTOM_FIELD_GRAPH_NO_RECORDS');
}
else
{
?>
<div id="container" style="height: <?php echo $height;?>"></div>
<script>
jQuery(function ($) {
    
    $('#container').highcharts({
	credits:false,
        chart: {
            type: 'pie',
            options3d: {
                enabled: true,
                alpha: 45
            }
        },
        title: {
            text: '<?php echo $module->title?>'
        },
        plotOptions: {
            pie: {
                innerSize: 100,
                depth: 45
            }
        },
        series: [{
            name: '<?php echo JText::_('MOD_CUSTOM_FIELD_GRAPH_TITLE')?>',
            data: <?php echo $data ? json_encode($data) : '[]'?>
        }]
    });
});
</script>
<?php } ?>
