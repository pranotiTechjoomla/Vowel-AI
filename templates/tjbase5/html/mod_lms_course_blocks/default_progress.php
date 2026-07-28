<?php
/**
 * @package     LMS_Shika
 * @subpackage  mod_lms_course_progress
 * @copyright   Copyright (C) 2009-2014 Techjoomla, Tekdi Technologies Pvt. Ltd. All rights reserved.
 * @license     GNU GPLv2 <http://www.gnu.org/licenses/old-licenses/gpl-2.0.html>
 * @link        http://www.techjoomla.com
 */
// No direct access.
defined('_JEXEC') or die;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
HTMLHelper::_('bootstrap.renderModal', 'a.tjmodal');
?>

<?php
// If user is not guest then show enrol or Buy now buttons
if ($mod_data->oluser->guest != 1 && !empty($mod_data->checkifuserenroled))
{
	if ($enrolment_pending == 0)
	{
		?>
	<div class="courseProgress br-0">
<!--
		<h6 class="font-600 txt-upper"><?php echo Text::_('COM_TJLMS_COURSE_PROGRESS')?></h6>
-->

		<div class="progressDiv center text-center p-15">
			<div class="progress-pie-chart" data-percent="<?php echo $mod_data->progress_in_percent; ?>"><!--Pie Chart -->
				<div class="ppc-progress">
					<div class="ppc-progress-fill"></div>
				</div>
				<div class="ppc-percents">
				<div class="pcc-percents-wrapper">
					<img src="<?php echo JUri::root();?>templates/tjbase5/assets/custom/images/assets/medal.svg" width="30" style="filter: invert(0.50);">
<!--
					<span><?php //echo round($mod_data->progress_in_percent); ?>%</span>
-->
				</div>
				</div>
			</div><!--End Chart -->
			<?php if ($mod_data->progress_in_percent == 100 && $course->certificate_term != 0): ?>
					<?php if (!$mod_data->isExpired && isset($mod_data->certificateId)):

						// Get TJcertificate url for display certificate
						$urlOpts          = array ();
						$certificateLink  = TJCERT::Certificate($course->certficateId)->getUrl($urlOpts, false);
					?>
						<a href="<?php echo $certificateLink?>">
							<button class="btn btn-large btn-success tjlms-btn-flat">
								<?php echo Text::_('COM_TJLMS_GET_CERTIFICATE');?>
							</button>
						</a>
					<?php elseif($mod_data->isExpired):
					?>
						<div class="cert_expired_title center"><strong><?php echo Text::_('MOD_LMS_COURSE_CERTIFICATES_EXPIRED') ;?></strong></div>
					<?php endif; ?>
			<?php endif; ?>
		</div>
	</div>
<?php
	}
} ?>

