<?php
/**
 * @package     LMS_Shika
 * @subpackage  mod_lms_course_display
 * @copyright   Copyright (C) 2009-2020 Techjoomla, Tekdi Technologies Pvt. Ltd. All rights reserved.
 * @license     GNU GPLv2 <http://www.gnu.org/licenses/old-licenses/gpl-2.0.html>
 * @link        http://www.techjoomla.com
 */
// No direct access.
defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Plugin\PluginHelper;

HTMLHelper::_('behavior.modal');
HTMLHelper::script('templates/tjbase5/assets/custom/js/owl.carousel-2.3.4.min.js');

$document      = Factory::getDocument();
$document->addScriptDeclaration('courseCount = parseInt("' . count($courses) . '");');

$count         = count($courses);
$courseCount   = $count != 0 ? "(" . sprintf("%02d", $count) . ")" : "";
$module->title = $module->title . $courseCount;
$app = Factory::getApplication();

if (count($courses) > 3 || (Factory::getApplication()->client->mobile && count($courses) > 1))
{
	$owl = 'id="carousel-container-course" class="owl-pins-carousel owl-carousel owl-theme owlSlider-' . $module->id . '"';
}
else
{
	$owl = 'class="tjlms-course-pin row d-flex flex-wrap align-items-center justify-content-center"';
}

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
		$template = $app->getTemplate(true)->template;
		$override = JPATH_SITE . '/templates/' . $template . '/html/layouts/com_tjlms/';
		$setLayout = str_replace(':', '', strstr($params->get('layout'), ':'));
		$basePath = JPATH_SITE . '/components/com_tjlms/layouts/';

		if ($setLayout == 'default')
		{
			$setLayout = 'course';
		}

		// Check course pin layout override exits in template.
		if (JFile::exists($override . $setLayout . 'pin.php'))
		{
			$layout = new FileLayout($setLayout . 'pin', $override);
		}
		else
		{
			$layout = new FileLayout($setLayout . 'pin', $basePath);
		}

		if (!empty($courses))
		{
			

			foreach ($courses as $data)
			{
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
	dots:true,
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
