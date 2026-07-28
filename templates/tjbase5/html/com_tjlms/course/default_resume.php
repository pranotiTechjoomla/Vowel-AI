<?php
/**
 * @package     Shika
 * @subpackage  com_tjlms
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2019 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Plugin\PluginHelper;

PluginHelper::importPlugin('content');

$jlikeresult = Factory::getApplication()->triggerEvent('OnAftercourseTitle', array('com_tjlms.course', $this->course_id, $course->title));

if ($this->oluser->id && $this->item->enrolled == 1 && !$this->item->userEnrollment->expired)
{

?>
<div class="after-enroll resume-module">
	<div class="col-xs-12 col-sm-12 pl-0">
		<!-- <div class="shrink-div d-flex percent">
			<div class="col-xs-10 pl-0">
				<div class="progress un-course-progress my-10">
					<div class="progress-bar progress-bar-success progress-bar-striped"
						role="progressbar" aria-valuenow="<?php echo $this->courseProgress['completionPercent']; ?>" aria-valuemin="0"
						aria-valuemax="100" style="width: <?php echo $this->courseProgress['completionPercent']; ?>%">
					</div>
				</div>
			</div>

			<span>(</span><?php echo round($this->courseProgress['completionPercent']);?><span>%)</span>
		</div> -->
		<div class="course-lesson-progress row">
			<?php if (!empty($this->moduleData['currentLesson'])) { ?>
				<div class="col-xs-12 shrink-div">
<!--
					<div class="col-10 pull-left mb-10 p-relative">
					<img class="d-inline p-absolute top-5" alt="module icon"
					title="<?php echo $this->moduleData['currentModule']->name; ?>"
					src="media/com_tjlms/images/degree.svg">
					<div class="ml-30">
						<span class="font-600 module-count "><?php echo Text::sprintf('COM_TJLMS_COURSEPROGRESS_MODULE_STAT',(array_search($this->moduleData['currentModule']->id,array_keys($this->item->toc)) + 1), count($this->item->toc)); ?>
						</span> - <span
							class="module-current-name"><?php echo $this->moduleData['currentModule']->name; ?></span>
					</div>

					</div>
-->
				<?php if ($this->courseProgress['completionPercent'] != '100') { ?>
					<div class="pull-left mb-10">
						<img class="d-inline mr-5" alt="<?php echo $this->moduleData['currentLesson']->format; ?>"
						title="<?php echo $this->moduleData['currentLesson']->title; ?>"
						src="<?php echo JUri::root(true) . '/templates/tjbase5/assets/custom/images/assets/icons/' . $this->moduleData['currentLesson']->format . '.svg';?>" width="12" />
						<span class="nugget-current-name fs-13" title="<?php echo $this->moduleData['currentLesson']->title;?>">
							<?php
							$lesson_desc_char = 30;

							if (strlen($this->moduleData['currentLesson']->title) >= $lesson_desc_char)
							{
								echo HTMLHelper::_('string.truncate', $this->escape($this->moduleData['currentLesson']->title), $lesson_desc_char, false);
							}
							else
							{
								echo $this->moduleData['currentLesson']->title;
							}
							?>
							
							<?php //echo $this->moduleData['currentLesson']->title;
                            echo " | " ;
							?>
							<span class="font-600">
							<?php

							if ($this->moduleData['currentLesson']->ideal_time)
							{
								echo $this->escape(Tjlms::Utilities()->secToHours($this->moduleData['currentLesson']->ideal_time * 60, false));
							} ?>
							</span>

							<span class="font-600">
							<?php
							 echo ucfirst($this->moduleData['currentLesson']->format);
							?>
							</span>
						</span>
					</div>
				<?php }  ?>
				</div>
			<?php  } ?>
			<div class="col-xs-12 pull-left d-flex mobile-sticky-button">
			<?php

				if ($this->courseProgress['completionPercent'] == 100)
				{
					if ($this->item->certificate_term != 0 && !$this->modCourseBlocksParams['progress'])
					{
						// Check for certificate expired
						if (!$this->certificateExpired && isset($this->certficateId)):

							// Get TJcertificate url for display certificate
							$urlOpts = array ();
							$certificateLink = TJCERT::Certificate($this->certficateId)->getUrl($urlOpts, false);
							?>
							<a href="<?php echo $certificateLink?>">
								<button class="btn btn-primary btn-course ripple">
									<?php echo Text::_('COM_TJLMS_GET_CERTIFICATE');?>
								</button>
							</a>
						<?php elseif($this->certificateExpired):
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
							<a title="Course Completed" class="btn btn-primary btn-course disabled" type="button">
							<i class="fa fa-trophy" aria-hidden="true"></i>
							<?php echo Text::_('COM_TJLMS_COURSEPROGRESS_COURSE_COMPLETED'); ?></a>
						</span>
					<?php
					}
				}
				else
				{

					$lessonType = $this->moduleData['currentLesson']->free_lesson ? $this->moduleData['currentLesson']->free_lesson : 0;
					$courseId   = $this->autoEnroll ? $this->item->id : 0;

					$lessonUrl = $this->tjlmshelperObj->tjlmsRoute("index.php?option=com_tjlms&view=lesson&lesson_id=" . $this->moduleData['currentLesson']->id . "&tmpl=component", false);

					$onclick   = "open_lessonforattempt('" . addslashes(htmlspecialchars($lessonUrl)) . "','" . $this->launch_lesson_full_screen . "' , '" . $courseId . "', '" . $lessonType . "');";

					?>
						<button title=""
						class="btn btn-primary btn-course ripple"
						type="button" onclick="<?php echo $onclick; ?>"><?php echo Text::_('COM_TJLMS_COURSEPROGRESS_COURSE_CONTINUE'); ?></button>
					<?php
				}
?>
				<!-- Jlike code starts -->
				<?php if (!empty($jlikeresult[0])): ?>
					<div class="tjcourse-likes" id="jlike-container">
						<?php echo $jlikeresult[0]; ?>
					</div>
				<?php endif; ?>
				<!-- Jlike code ends -->

			</div>
		</div>
	</div>
</div>

<?php }?>


