<?php
/**
 * @package     LMS_Shika
 * @subpackage  mod_lms_course_display
 * @copyright   Copyright (C) 2009-2014 Techjoomla, Tekdi Technologies Pvt. Ltd. All rights reserved.
 * @license     GNU GPLv2 <http://www.gnu.org/licenses/old-licenses/gpl-2.0.html>
 * @link        http://www.techjoomla.com
 */
// No direct access.
defined('_JEXEC') or die;
JHTML::_('behavior.modal');
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;

$document = Factory::getDocument();
HTMLHelper::script('templates/tjbase5/assets/custom/js/owl.carousel-2.3.4.min.js');
HTMLHelper::stylesheet('media/com_tjlms/css/tjlms.min.css');
HTMLHelper::script('media/com_tjlms/js/common.js');

$document->addScriptDeclaration('courseCount = parseInt("' . count($courses) . '");');

$count         = count($courses);
$courseCount   = $count != 0 ? "(" . sprintf("%02d", $count) . ")" : "";
//~ $module->title = $module->title . $courseCount;
$module->title = $module->title;

//~ if (count($courses) > 5 || (Factory::getApplication()->client->mobile && count($courses) > 1))
//~ {
		$owl = 'id="carousel-container-course" class="owl-pins-carousel owl-carousel owl-theme owlSlider-' . $module->id . '"';
//~ }
//~ else
//~ {
	//~ $owl = 'class="tjlms-course-pin row d-flex flex-wrap align-items-center justify-content-center"';
//~ }

$userid = Factory::getUser()->id;

if (empty($courses))
{
	return false;
}

$cnt = count($courses);
?>
<div class="tjlms-slider">
<div <?php echo $owl; ?>>
	<?php
		$basePath = JPATH_SITE . '/templates/tjbase5/html/layouts/com_tjlms/';
		$layout = new JLayoutFile('ongoing-sliderpin', $basePath);

		if (!empty($courses))
		{
			

			foreach ($courses as $data)
			{
				$checkPrerequisiteCourseStatus = true;

				if (PluginHelper::isEnabled('tjlms', 'courseprerequisite'))
				{
					PluginHelper::importPlugin('tjlms');
					$checkPrerequisiteCourseStatus = Factory::getApplication()->triggerEvent('onCheckPrerequisiteCourseStatus', array($data->id, $userid));
					$checkPrerequisiteCourseStatus = $checkPrerequisiteCourseStatus[0];
				}

				$data = (array) $data;
				$data['pinclass'] = 'col-xs-12';
				$data['checkPrerequisiteCourseStatus'] = $checkPrerequisiteCourseStatus;
				echo $layout->render($data);
			}
		}
	?>
</div>
</div>
<script>
jQuery('.owlSlider-<?php echo $module->id; ?>').owlCarousel({
    loop:false,
	margin:15,
	nav:true,
	dots:false,
	autoplay: false,
	autoplayTimeout: 4000,
	autoplayHoverPause: true,
	responsiveClass: true,
    responsive:{
        0:{
            items:1
        },
		600:{
            items:2
        },
        1000:{
            items:4
        }
    }
});
jQuery( ".owl-prev").html('<i class="fa fa-angle-left fs-26" aria-hidden="true"></i>');
jQuery( ".owl-next").html('<i class="fa fa-angle-right fs-26" aria-hidden="true"></i>');
</script>
