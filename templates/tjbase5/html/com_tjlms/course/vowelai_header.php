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
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

$course       = $this->item;
$allowCreator = $this->tjlmsparams->get('allow_creator', 0);
$user         = Factory::getUser();

PluginHelper::importPlugin('content');
$jlikeresult = Factory::getApplication()->triggerEvent('OnAftercourseTitle', array('com_tjlms.course', $this->course_id, $course->title));

BaseDatabaseModel::addIncludePath(JPATH_SITE . '/components/com_tjlms/models', 'TjlmsModel');
$model       = BaseDatabaseModel::getInstance('course', 'TjlmsModel', array('ignore_request' => true));
$creatorInfo = $model->getCreatedInfo($course->created_by);

if (empty($creatorInfo->avatar))
{
	$creatorInfo->avatar = Uri::root(true) . '/media/com_tjlms/images/default/user.png';
}
?>
<div class="vowelai-hero">

	<?php echo $this->loadTemplate('message'); ?>

	<div class="vowelai-hero__inner">
		<div class="vowelai-hero__image" style="background-image: url('<?php echo $course->image; ?>');" itemprop="image" alt="<?php echo $this->escape($course->title); ?>"></div>

		<div class="vowelai-hero__body">
		  <?php /* 2026-08-05: restructured to match the reference design's meta row — each
			        icon+label pair is now its own flex group (.vowelai-hero__meta-item) so the
			        icon can sit at a fixed 8px gap from its label, and the instructor name is
			        wrapped in <strong> so it can be colored/weighted differently from the
			        "Instructor:" label, same as the reference's <strong>Vowel Admin</strong>.
			        See vowelai-course.css "Hero" section for the matching style (dated the same). */ ?>
			<div class="vowelai-hero__meta">
				<?php /* 2026-08-05: uses the template's own COM_TJLMS_COURSE_STARTED_DATE_FORMAT_TJBASE5
				        language key (en-GB.tpl_tjbase5.ini) for the reference's short date format
				        ("16 Jan 2021 19:17"), instead of Text::_('DATE_FORMAT_LC2') — that core
				        Joomla string resolves to "l, d F Y H:i" (see joomla.ini), i.e. "Saturday,
				        16 January 2021 19:17", which is both wider than the reference and shared
				        globally, so a dedicated template-level key was added rather than a literal
				        format string here or an edit to the global one. */ ?>
				<span>STARTED ON: <?php echo HTMLHelper::date($course->start_date, Text::_('COM_TJLMS_COURSE_STARTED_DATE_FORMAT_TJBASE5')); ?></span>
				<span class="vowelai-hero__meta-sep">|</span>
				<span class="vowelai-hero__meta-item"><i class="fa fa-users" aria-hidden="true"></i><?php echo count($this->totalEnrolledUsers); ?> LEARNERS</span>
				<span class="vowelai-hero__meta-sep">|</span>
				<span class="vowelai-hero__meta-item"><i class="fa fa-graduation-cap" aria-hidden="true"></i>INSTRUCTOR: <strong><?php echo $this->escape($creatorInfo->name); ?></strong></span>
			</div>

			<h1 itemprop="name" class="vowelai-hero__title"><?php echo $course->title; ?></h1>

			<?php echo $this->loadTemplate('tldr'); ?>

			<div class="vowelai-hero__actions">
				<?php
				if (($this->item->type == 1 && !$allowCreator) || ($this->item->type == 1 && $allowCreator && $course->created_by != $user->id))
				{
					$courseDataBuy = array();
					$courseDataBuy['id'] = $this->item->id;
					$courseDataBuy['allowBuy'] = $this->item->allowBuy;
					$courseDataBuy['checkPrerequisiteCourseStatus'] = $this->checkPrerequisiteCourseStatus;
					echo LayoutHelper::render('course.buy', $courseDataBuy);
				}
				elseif (($this->item->allowEnroll && !$allowCreator) || ($this->item->allowEnroll && $allowCreator && $course->created_by != $user->id))
				{
					$courseDataEnroll = array();
					$courseDataEnroll['id'] = $this->item->id;
					$courseDataEnroll['title'] = $this->item->title;
					$courseDataEnroll['jlikeresult'] = $jlikeresult[0];
					$courseDataEnroll['checkPrerequisiteCourseStatus'] = $this->checkPrerequisiteCourseStatus;
					echo LayoutHelper::render('course.enroll', $courseDataEnroll);
				}

				if (($this->item->userOrder->status == 'C' || $this->item->userEnrollment->id) && !empty($this->item->toc))
				{
					echo $this->loadTemplate('resume');
				}
				?>
			</div>
		</div>
	</div>
</div>
