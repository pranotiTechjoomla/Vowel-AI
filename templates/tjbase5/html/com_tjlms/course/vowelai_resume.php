<?php
/**
 * @package     Shika
 * @subpackage  com_tjlms
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;

PluginHelper::importPlugin('content');
$jlikeresult = Factory::getApplication()->triggerEvent('OnAftercourseTitle', array('com_tjlms.course', $this->course_id, $this->item->title));

if ($this->oluser->id && $this->item->enrolled == 1 && !$this->item->userEnrollment->expired)
{
	?>
	<div class="vowelai-resume">
		<?php if ($this->courseProgress['completionPercent'] == 100) : ?>

			<?php if ($this->item->certificate_term != 0 && !$this->modCourseBlocksParams['progress']) : ?>

				<?php if (!$this->certificateExpired && isset($this->certficateId)) : ?>
					<?php $certificateLink = TJCERT::Certificate($this->certficateId)->getUrl(array(), false); ?>
					<a href="<?php echo $certificateLink; ?>" class="vowelai-btn vowelai-btn--primary">
						<?php echo Text::_('COM_TJLMS_GET_CERTIFICATE'); ?>
					</a>
				<?php elseif ($this->certificateExpired) : ?>
					<div class="vowelai-resume__expired">
						<?php echo Text::_('COM_TJLMS_COURSE_CERTIFICATES_EXPIRED'); ?>
					</div>
				<?php endif; ?>

			<?php else : ?>
				<span class="vowelai-btn vowelai-btn--disabled">
					<i class="fa fa-trophy" aria-hidden="true"></i>
					<?php echo Text::_('COM_TJLMS_COURSEPROGRESS_COURSE_COMPLETED'); ?>
				</span>
			<?php endif; ?>

		<?php else :
			$lessonType = $this->moduleData['currentLesson']->free_lesson ? $this->moduleData['currentLesson']->free_lesson : 0;
			$courseId   = $this->autoEnroll ? $this->item->id : 0;
			$lessonUrl  = $this->tjlmshelperObj->tjlmsRoute('index.php?option=com_tjlms&view=lesson&lesson_id=' . $this->moduleData['currentLesson']->id . '&tmpl=component', false);
			$onclick    = "open_lessonforattempt('" . addslashes(htmlspecialchars($lessonUrl)) . "','" . $this->launch_lesson_full_screen . "' , '" . $courseId . "', '" . $lessonType . "');";
			?>
			<!--<button type="button" class="vowelai-btn vowelai-btn--primary" onclick="<?php echo $onclick; ?>">
				<?php echo Text::_('COM_TJLMS_COURSEPROGRESS_COURSE_CONTINUE'); ?>
				<i class="fa fa-arrow-right" aria-hidden="true"></i>
			</button>-->
			<button type="button" class="vowelai-btn vowelai-btn--primary" onclick="<?php echo $onclick; ?>">
				Continue Course
				<i class="fa fa-arrow-right" aria-hidden="true"></i>
			</button>
		<?php endif; ?>

		<?php if (!empty($jlikeresult[0])) : ?>
			<div class="tjcourse-likes" id="jlike-container">
				<?php echo $jlikeresult[0]; ?>
			</div>
		<?php endif; ?>
	</div>
	<?php
}
?>
