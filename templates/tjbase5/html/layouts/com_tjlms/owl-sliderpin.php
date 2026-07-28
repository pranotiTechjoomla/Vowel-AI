<?php
/**
 * @package     TJLms
 * @subpackage  com_shika
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
Use Joomla\Registry\Registry;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

HTMLHelper::_('behavior.tooltip');
HTMLHelper::_('behavior.modal');

$data         = $displayData;
$app          = Factory::getApplication();
$comparams    = ComponentHelper::getParams('com_tjlms');
$courseName   = $data['title'];
$allowCreator = $comparams->get('allow_creator', 0);
$user         = Factory::getUser();

BaseDatabaseModel::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_tjlms/models');
$tjlmsModelcourse = BaseDatabaseModel::getInstance('course', 'TjlmsModel', array('ignore_request' => true));
$enrollmentData = $tjlmsModelcourse->enrollmentStatus((object) $data);
$data = array_merge((array) $data, (array) $enrollmentData);

BaseDatabaseModel::addIncludePath(JPATH_SITE . '/components/com_jlike/models');
$jlikemodel      = BaseDatabaseModel::getInstance('jlike_Likes', 'JlikeModel', array('ignore_request' => true));
$commentsCount   = $jlikemodel->getCommentsCount($data['id'], 'com_tjlms.course', '0');
$currentDateTime = Factory::getDate()->toSql();

$template = $app->getTemplate(true)->template;
$override = JPATH_SITE . '/templates/' . $template . '/html/layouts/com_tjlms/course/';

if ($data['start_date'] >= $currentDateTime)
{
	$data['url'] = "javascript:void(0);";
}

if (is_array($commentsCount))
{
	$commentsCount = $commentsCount[0];
}

$menuitem   = $app->getMenu()->getActive(); // Get the active item
$menuParams = $menuitem->params;

$module       = ModuleHelper::getModule('mod_lms_course_display');
$moduleParams = new Registry($module->params);
?>
<div class="pin">
	<div class="thumbnail p-0">
		<div class="relative">
			<!--COURSE IMAGE PART-->
			<a href="<?php echo  $data['url']; ?>" title="<?php echo $this->escape($courseName); ?>">
				<div class="d-block bg-center bg-cover bg-repn pin__image overlay overlay-course" style="background:url('<?php echo $data['image'];?>');">
					<div class="pin__details pin__details--top">
						<?php  if ($menuParams['pin_view_category'] || $moduleParams->get('pin_view_category')) {?>
						<span class="cat"><?php echo $data['cat']; ?></span>
						<?php } ?>
						<div class="pull-right">
							<?php if ($menuParams['pin_view_likes'] || $moduleParams->get('pin_view_likes')) {?>
							<img src="<?php echo JUri::root();?>templates/tjbase5/assets/custom/images/assets/comment.svg" style="vertical-align: inherit;"/>
							<span class="count">
								<b><?php echo $commentsCount; ?>
								</b>
							</span>
						<?php }
							if ($menuParams['pin_view_enrollments'] || $moduleParams->get('pin_view_enrollments')) {?>
							<img src="<?php echo JUri::root();?>templates/tjbase5/assets/custom/images/assets/enrolled-users.svg" style="vertical-align: inherit;"/>
							<span class="count"><b><?php echo $data['enrolled_users_cnt']; ?></b></span>
							<?php } ?>
						</div>
					</div>

					<div class="pin__details pin__details--bottom">
						<div class="pin__title">
							<h4 class="pb-0">
								<?php echo $this->escape($courseName); ?>
							</h4>
							<small>
								<img src="<?php echo JUri::root();?>templates/tjbase5/assets/custom/images/assets/course_screen.svg"/>
								<span class="px-5 font-600">COURSE</span>
							</small>
						</div>
					</div>

				</div>
			</a>

			<!-- Course tags -->
			<?php if ($menuParams['pin_view_tags'] || $moduleParams->get('pin_view_tags'))
			{
				if (!empty($data['course_tags'])) {

					if (JFile::exists($override . 'coursepintags.php'))
					{
						echo LayoutHelper::render('com_tjlms.course.coursepintags', $data);
					}
					else
					{
						echo LayoutHelper::render('course.coursepintags', $data, JPATH_SITE . '/components/com_tjlms/layouts');
					}
				}
			} ?>

		</div>

		<div class="pin__body p-10">
			<!-- dummy lesson name content -->
			<?php if ($data['enrolled'] == '0' || $data['userEnrollment']->expired) : ?>
				<div class="pin__body--lesson mb-5">
					<?php echo !empty($data['displayPrice']) ? $data['displayPrice'] : $data['formatted_price']; ?>
				</div>

				<div class="tjlmspin__caption_desc percent">
				<?php

					$short_desc_char = $comparams->get('pin_short_desc_char', 80, 'INT');

					if (strlen($data['short_desc']) >= $short_desc_char)
					{
						echo HTMLHelper::_('string.truncate', $this->escape($data['short_desc']), $short_desc_char, false);
					}
					else
					{
						echo $this->escape($data['short_desc']);
					}
				?>
				</div>
			<?php endif; ?>
			<div class="pin__btn-center">
			<?php
				$basePath = JPATH_SITE . '/templates/tjbase5/html/layouts/com_tjlms/course/';

				if (($data['allowBuy'] && !$allowCreator) || ($data['allowBuy'] && $allowCreator && $data['created_by'] != $user->id))
				{
					$layout = new JLayoutFile('buy', $basePath);

					$courseData             = array();
					$courseData['id']       = $data['id'];
					$courseData['title']    = $data['title'];
					$courseData['allowBuy'] = $data['allowBuy'];

					echo $layout->render($courseData);

					// echo LayoutHelper::render('course.buy', $courseData);
				}
				elseif ($data['allowEnroll'])
				{
					if ($data['start_date'] <= $currentDateTime)
					{
						$layout              = new JLayoutFile('enroll', $basePath);
						$courseData          = array();
						$courseData['id']    = $data['id'];
						$courseData['title'] = $data['title'];

						echo $layout->render($courseData);
					}
					else
					{
						$startDate      = new DateTime(Factory::getDate($data['start_date'], 'UTC'));
						$currentDate    = new DateTime(Factory::getDate($currentDateTime, 'UTC'));
						$dateDiff       = date_diff($currentDate, $startDate);
						$remainingDays  = $dateDiff->d;
						$remainingHours = $dateDiff->h;
						?>
						<div style="color: black; padding-bottom: 10px;">
						<?php
							if ($remainingDays == 1)
							{
								echo Text::_('COM_TJLMS_COURSE_START_TOMORROW');
							}
							elseif ($remainingDays == 0)
							{
								echo Text::sprintf('COM_TJLMS_COURSE_START_HOURS', $remainingHours);
							}
							else
							{
								echo Text::sprintf('COM_TJLMS_COURSE_START_DAYS', $remainingDays);
							}?>
						</div><?php
					}
				}
				else
				{
					$layout              = new JLayoutFile('resume', $basePath);
					$courseData          = array();
					$courseData['id']    = $data['id'];
					$courseData['title'] = $data['title'];

					// echo LayoutHelper::render('course.enroll', $courseData);

					echo $layout->render($courseData);
				?>
				<?php
				}
			?>
			</div>
		</div>
	</div>
</div>
