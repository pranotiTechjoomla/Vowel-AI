<?php
/**
 * @package     Shika
 * @subpackage  com_tjlms
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 *
 * "Structured Courses" AI-tab panel. This is the one tab backed by real data: it reuses the
 * existing Overview / Lesson Plan / Discussions content (same as vowel.php) plus a course
 * information sidebar built from data already available on the view (creator, enrollment,
 * progress, certificate term).
 */

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

$course = $this->item;

BaseDatabaseModel::addIncludePath(JPATH_SITE . '/components/com_jlike/models');
$jlikemodel    = BaseDatabaseModel::getInstance('jlike_Likes', 'JlikeModel', array('ignore_request' => true));
$commentsCount = $jlikemodel->getCommentsCount($course->id, 'com_tjlms.course', '0', '');

if (is_array($commentsCount))
{
	$commentsCount = $commentsCount[0];
}

BaseDatabaseModel::addIncludePath(JPATH_SITE . '/components/com_tjlms/models', 'TjlmsModel');
$courseModel = BaseDatabaseModel::getInstance('course', 'TjlmsModel', array('ignore_request' => true));
$creatorInfo = $courseModel->getCreatedInfo($course->created_by);

$completionPercent = round($this->courseProgress['completionPercent']);
?>
<div class="vowelai-structured">
	<div class="vowelai-structured__main">

		<div class="vowelai-subtabs" data-vowelai-tabgroup>
			<div class="vowelai-subtabs__bar" role="tablist">
				<?php if (!empty($course->description)) : ?>
					<button type="button" class="vowelai-subtabs__btn is-active" data-tab-target="vowelai-subpanel-overview" role="tab" aria-selected="true">
						Overview
					</button>
				<?php endif; ?>

				<button type="button" class="vowelai-subtabs__btn<?php echo empty($course->description) ? ' is-active' : ''; ?>" data-tab-target="vowelai-subpanel-lessonplan" role="tab" aria-selected="<?php echo empty($course->description) ? 'true' : 'false'; ?>">
					Lesson Plan <?php echo $this->lesson_count != 0 ? '(' . sprintf('%02d', $this->lesson_count) . ')' : ''; ?>
				</button>

				<?php if (!empty($this->onAftercourseContent)) : ?>
					<button type="button" class="vowelai-subtabs__btn" data-tab-target="vowelai-subpanel-discussions" role="tab" aria-selected="false">
						Discussions <?php echo $commentsCount != 0 ? '(' . sprintf('%02d', $commentsCount) . ')' : ''; ?>
					</button>
				<?php endif; ?>
			</div>

			<?php if (!empty($course->description)) : ?>
				<div id="vowelai-subpanel-overview" data-tab-panel class="vowelai-subtabs__panel is-active">
					<div class="vowelai-longdesc">
						<?php echo $course->description; ?>
					</div>

					<?php if ($this->tjlmsparams->get('enable_tags') == 1 && !empty($course->course_tags->itemTags)) : ?>
						<hr class="hr hr-condensed" />
						<?php
							$course->tagLayout = new FileLayout('course.tags', JPATH_SITE . '/components/com_tjlms/layouts');
							echo $course->tagLayout->render($course->course_tags->itemTags);
						?>
					<?php endif; ?>
				</div>
			<?php endif; ?>

			<div id="vowelai-subpanel-lessonplan" data-tab-panel class="vowelai-subtabs__panel<?php echo empty($course->description) ? ' is-active' : ''; ?>">
				<?php echo $this->loadTemplate('toc'); ?>
			</div>

			<?php if (!empty($this->onAftercourseContent)) : ?>
				<div id="vowelai-subpanel-discussions" data-tab-panel class="vowelai-subtabs__panel">
					<div class="courseComment">
						<?php echo $this->onAftercourseContent; ?>
					</div>
				</div>
			<?php endif; ?>
		</div>
	</div>

	<div class="vowelai-structured__side">

		<div class="vowelai-side-card vowelai-side-card--progress">
			<div class="vowelai-progress-ring" style="--pct: <?php echo (int) $completionPercent; ?>;">
				<div class="vowelai-progress-ring__inner">
					<i class="fa fa-star" aria-hidden="true"></i>
				</div>
			</div>
			<div class="vowelai-side-card__title">Certificate <?php echo $completionPercent == 100 ? 'earned' : 'in progress'; ?></div>
			<div class="vowelai-side-card__sub">Complete all lessons to earn your badge</div>
		</div>

		<div class="vowelai-side-card">
			<h5 class="vowelai-side-card__heading"><i class="fa fa-info-circle" aria-hidden="true"></i> Course Information</h5>
			<dl class="vowelai-side-card__list">
				<dt>Creator</dt>
				<dd><?php echo $this->escape($creatorInfo->name); ?></dd>

				<dt>Published Date</dt>
				<dd><?php echo HTMLHelper::date($course->start_date, Text::_('DATE_FORMAT_LC2')); ?></dd>

				<dt>Certificate Term</dt>
				<dd><?php echo !empty($course->certificate_term) ? $this->escape($course->certificate_term) : 'Complete all lessons'; ?></dd>
			</dl>
		</div>

		<?php if (!empty($this->totalEnrolledUsers)) : ?>
		<div class="vowelai-side-card">
			<h5 class="vowelai-side-card__heading">Enrolled Users</h5>
			<div class="vowelai-avatars">
				<?php foreach (array_slice($this->totalEnrolledUsers, 0, 8) as $enrolledUser) :
					$initials = !empty($enrolledUser->name) ? mb_substr($enrolledUser->name, 0, 1) : '?';
					?>
					<span class="vowelai-avatar" title="<?php echo $this->escape($enrolledUser->name); ?>"><?php echo $this->escape(mb_strtoupper($initials)); ?></span>
				<?php endforeach; ?>
			</div>
		</div>
		<?php endif; ?>

		<?php if (!empty($this->extraData)) : ?>
		<div class="vowelai-side-card">
			<h5 class="vowelai-side-card__heading"><?php echo Text::_('COM_TJLMS_TITLE_COURSE_FIELDS'); ?></h5>
			<dl class="vowelai-side-card__list">
				<?php foreach ($this->extraData as $field) :
					if (empty($field->value) || $field->type == 'user' || is_array($field->value))
					{
						continue;
					}
					?>
					<dt><?php echo $this->escape($field->label); ?></dt>
					<dd><?php echo $field->type == 'file' ? '' : $field->value; ?></dd>
				<?php endforeach; ?>
			</dl>
		</div>
		<?php endif; ?>

	</div>
</div>
