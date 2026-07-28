<?php
/**
 * @package     Shika
 * @subpackage  com_tjlms
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

$data                   = $displayData;
BaseDatabaseModel::addIncludePath(JPATH_SITE . '/components/com_tjlms/models');
$tjlmsModelcourse       = BaseDatabaseModel::getInstance('course', 'TjlmsModel', array('ignore_request' => true));
$courseData             = $tjlmsModelcourse->getData($data['id']);
$comtjlmstrackingHelper = new comtjlmstrackingHelper;
$comtjlmsHelper         = new comtjlmsHelper;
$user                   = Factory::getUser();
$courseTrack            = TjLms::Coursetrack($user->id, $courseData->id);
$courseTrackEntry       = $comtjlmstrackingHelper->getCourseTrackEntry($courseData->id, $user->id);
$courseProgress         = $courseTrack->getProgress($courseTrackEntry);
$moduleData             = $courseTrack->getCourseResumeModule($courseData->toc);
$params                 = JComponentHelper::getParams('com_tjlms');
$launchLessonFullScreen = $params->get('launch_full_screen', '0', 'INT');

// Get certificate data for display certificate
$certificateData    = $tjlmsModelcourse->checkCertificateIssued($courseData->id, $user->id);
$certficateId       = $certificateData[0]->id;
$certificateExpired = 0;

if ($certficateId)
{
	JLoader::import('components.com_tjcertificate.includes.tjcertificate', JPATH_ADMINISTRATOR);
	$tjCert              = TJCERT::Certificate();
	$certificateObj      = $tjCert->validateCertificate($certificateData[0]->unique_certificate_id);

	if (!$certificateObj->id)
	{
		$certificateExpired = 1;
	}
}

if ($user->id && $courseData->enrolled == 1 && !$courseData->userEnrollment->expired)
{
?>
<div class="after-enroll resume-module">
	<div class="percent">
	<?php if (!empty($moduleData['currentLesson'])) { 
        $lessonUrl = $comtjlmsHelper->tjlmsRoute("index.php?option=com_tjlms&view=lesson&lesson_id=" . $moduleData['currentLesson']->id . "&tmpl=component", false);
			$onclick = "open_lessonforattempt('" . addslashes(htmlspecialchars($lessonUrl)) . "','" . $launchLessonFullScreen ."');";?>
		<div class="row pin-resume-bar">
			<!-- <div class="col-xs-9 pr-5">
				<div class="progress un-course-progress my-1">
					<div class="progress-bar progress-bar-success progress-bar-striped"
						role="progressbar" aria-valuenow="<?php echo $courseProgress['completionPercent']; ?>" aria-valuemin="0"
						aria-valuemax="100" style="width: <?php echo $courseProgress['completionPercent']; ?>%">
					</div>
				</div>
			</div> -->
			<div class="col-sm-6 col-xs-6"><span class="completion-progress"><?php echo round($courseProgress['completionPercent']);?></span><span class="completion-text"> % <br>Completion</sapn></div>
		     <div class="col-sm-6 col-xs-6 text-center pt-5"><img src="<?php echo JURI::root();?>images/FAB.png" alt="" class="play-btn" style="width:40%;height:auto;cursor:pointer;" onclick="<?php echo $onclick; ?>"></div>
		</div>
		<?php } ?>
		<div class="course-lesson-progress row pt-10">
			<?php if (!empty($moduleData['currentLesson']) && $courseProgress['completionPercent'] != '100') { ?>
				<div class="col-xs-12 small">
					<div class="pull-left mb-5">
						<span class="">
							<?php echo "Up Next: ";
							?>
							<img class="d-inline mr-5" alt="<?php echo $moduleData['currentLesson']->format; ?>"
						title="<?php echo $moduleData['currentLesson']->title; ?>"
						src="<?php echo JUri::root(true) . '/templates/tjbase5/assets/custom/images/assets/icons/' . $moduleData['currentLesson']->format . '.svg';?>" style="width:12px;" />

							<?php
                            echo " | " ;
							?>
							<span class="font-600">
							<?php

							if ($moduleData['currentLesson']->ideal_time)
							{
								echo $this->escape(Tjlms::Utilities()->secToHours($moduleData['currentLesson']->ideal_time * 60, false));
							} ?>
							</span>

							<span class="font-600">
							<?php
							 echo ucfirst($moduleData['currentLesson']->format);
							?>
							</span>
						</span>
					</div>
				</div>
			<?php  } ?>

			<!-- dummy div for lesson title  -->
			<?php if (!empty($moduleData['currentLesson']) && $courseProgress['completionPercent'] != '100') { ?>
				<div class="col-xs-12 small">
					<div class="pin__body--lesson mb-5 text-truncate">
							<?php echo $moduleData['currentLesson']->title; ?>
					</div>
				</div>
			<?php } ?>

				<!-- dummy div for  lessson description -->
				<div class="col-xs-12">
					<div class="pull-left mb-5 tjlmspin__caption_desc">
						<?php
							$short_desc_char = $params->get('pin_short_desc_char', 75, 'INT');

							if ($moduleData['currentLesson']->description && $courseProgress['completionPercent'] != '100')
							{
								if(strlen($moduleData['currentLesson']->description) >= $short_desc_char)
								{
									echo HTMLHelper::_('string.truncate', $this->escape($moduleData['currentLesson']->description), $short_desc_char, false);
								}
								else
								{
									echo $this->escape($moduleData['currentLesson']->description);
								}
							}
						?>
					</div>
					<div class="pull-left">
						<?php if (empty($moduleData['currentLesson']) || $courseProgress['completionPercent'] == '100')
							{
								if (strlen($courseData->short_desc) >= $short_desc_char)
								{
									echo HTMLHelper::_('string.truncate', $this->escape($courseData->short_desc), $short_desc_char, false);
								}
								else
								{
									echo $this->escape($courseData->short_desc);
								}
							}?>
					</div>
				</div>

			<div class="col-xs-12 pin__btn-center">
				<div class="pin__body--btn mobile-sticky-button">
				<?php

				if ($courseProgress['completionPercent'] == 100)
				{
					if ($courseData->certificate_term != 0)
					{
						// Check for certificate expired
						if (!$certificateExpired && isset($certficateId)):

							// Get TJcertificate url for display certificate
							$urlOpts = array ();
							$certificateLink = TJCERT::Certificate($certficateId)->getUrl($urlOpts, false);
							?>
							<span>
								<a href="<?php echo $certificateLink?>">
									<button class="btn btn-primary ripple">
										<?php echo JText::_('COM_TJLMS_GET_CERTIFICATE');?>
									</button>
								</a>
						</span>
						<?php elseif($certificateExpired):
						?>
						<div class="cert_expired_title center">
							<strong>
								<?php echo JText::_('COM_TJLMS_COURSE_CERTIFICATES_EXPIRED') ;?>
							</strong>
						</div>
					<?php endif; ?>
					<?php
					}
					else
					{?>
						<span>
							<a title="Course Completed" class="btn btn-primary disabled" type="button">
							<i class="fa fa-trophy" aria-hidden="true"></i>
							<?php echo Text::_('COM_TJLMS_COURSEPROGRESS_COURSE_COMPLETED'); ?></a>
						</span>
					<?php
					}
				}
				else
				{
					if (!empty($moduleData['currentLesson']))
					{

						$lessonUrl = $comtjlmsHelper->tjlmsRoute("index.php?option=com_tjlms&view=lesson&lesson_id=" . $moduleData['currentLesson']->id . "&tmpl=component", false);
						$onclick = "open_lessonforattempt('" . addslashes(htmlspecialchars($lessonUrl)) . "','" . $launchLessonFullScreen ."');";
						?>
							<span>
								<a title="Resume plan" class="btn btn-primary ripple btn-continue"
								type="button" onclick="<?php echo $onclick; ?>"><?php echo Text::_('COM_TJLMS_CONTINUE_TJBASE5'); ?></a>
							</span>
						<?php
					}
					else
					{
					?>
						<span>
							<a title="User Enrolled" class="btn btn-primary ripple disabled" type="button">
							<?php echo Text::_('COM_TJLMS_STUDENT'); ?></a>
						</span>
					<?php
					}
				}
				?>
				</div>
			</div>
		</div>
	</div>
</div>

<?php } elseif ($courseData->userOrder->status == 'P')
{ ?>
		<div class="pin__body--btn mt-10">
			<button title="<?php echo Text::_('COM_TJLMS_ENROLL_PENDING_BUTTON_TITLE');?>" class='btn btn-primary ripple disabled'>
			<?php echo Text::_('COM_TJLMS_ENROLL_PENDING_BUTTON');?></button>
		</div>
<?php }?>


