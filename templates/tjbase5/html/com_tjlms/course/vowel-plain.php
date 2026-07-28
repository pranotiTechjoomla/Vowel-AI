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
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Helper\ModuleHelper;

HTMLHelper::_('bootstrap.tooltip');
HTMLHelper::_('bootstrap.renderModal', 'a.tjmodal');
HTMLHelper::_('jquery.token');

$app          = Factory::getApplication();
$document     = Factory::getDocument();
$renderer     = $document->loadRenderer('module');
$currency     = $this->tjlmsparams->get('currency', '', 'STRING');
$allowCreator = $this->tjlmsparams->get('allow_creator', 0, 'INT');
$course       = $this->item;
$showbuy      = $planExpire = 1;
$renew        = 0;
$user         = Factory::getUser();

?>
<div itemscope itemtype="https://schema.org/Course">
	<div class="<?php echo COM_TJLMS_WRAPPER_DIV; ?> tjBs3">
		<div id="com_tjlms_course_content" class="com_tjlms_content com_tjlms_course_content">
		<!-- Course details -->
		<div class="plain-toc-page container-fluid">
			<div class="<?php echo $courseMainClass; ?>">
				<!--Course image and desc -->
				<div class="row courseHeader-relative">
					<div class="col-xs-12 col-md-10">
						<?php echo $this->loadTemplate('header'); ?>
					</div>
					<div class="col-xs-12 col-md-3 hidden-lg">
						<!-- Estimated time and Course Progress module (lmscourse_progress) to be rendered here -->
						<?php
						 jimport('joomla.application.module.helper');

						$modules = ModuleHelper::getModules('lmscourse_progress');
						foreach ($modules as $module) {
						echo ModuleHelper::renderModule($module);
						}
						?>
					</div>
				</div>
				<!--Course image and desc ends -->
				
				<?php
						$course_blocksHTML = '';
						$renderer          = $document->loadRenderer('module');
						$modules           = ModuleHelper::getModules( 'tjlms_course_blocks' );

						if ($modules)
						{
							ob_start();
							foreach ($modules as $module)
							{
								$attribs['style']  = 'xhtml';
								$course_blocksHTML .= $renderer->render($module, $attribs);
							}

							ob_get_clean();

							$courseMainClass   = 'col-xs-12 col-sm-12';
							$courseblocksClass = '';

							if (!empty($course_blocksHTML))
							{
								$courseMainClass .= " col-xs-12 col-md-8";
								$courseblocksClass = ' col-xs-12 col-sm-4 overview__inst';
							}
						}
				?>
				<div class="row">
					<div class="<?php echo $courseMainClass; ?>">
					<div class="tabs pt-0">
						<ul class="nav nav-tabs">
							<?php if (!empty($course->description)) { ?>
								<li class="<?php echo !empty($course->enrolled) ? '' : 'active'; ?>">
									<a data-toggle="tab" href="#overview">
										<img class="invert hidden-sm hidden-md hidden-lg" src="<?php echo Uri::root();?>templates/tjbase5/assets/custom/images/assets/overview-icon.svg">
										<span class="hidden-xs">Overview</span>
									</a>
								</li>
							<?php } ?>
							<li class="lesson-plan-li <?php echo !empty($course->enrolled) || empty($course->description) ? 'active' : ''; ?>">
								<a data-toggle="tab" href="#tjlms_course_toc">
									<img src="<?php echo Uri::root();?>templates/tjbase5/assets/custom/images/assets/books.svg">
									<span class="hidden-xs">Lessons 
									<?php //echo $this->lesson_count != 0 ? "(" . sprintf("%02d", $this->lesson_count) . ")": ""; ?>
									</span>
								</a>
							</li>
							<?php
							if (!empty($this->onAftercourseContent))
							{
								?>
								<li>
									<a data-toggle="tab" href="#discussions">
										<img src="<?php echo Uri::root();?>templates/tjbase5/assets/custom/images/assets/chat-msg-unread.svg">
										<span class="hidden-xs">Discussions <span id="total_comments" class="ml-0"><?php echo $this->comments_count[0] != 0 ? "(" . sprintf("%02d", $this->comments_count[0]) . ")" : ""; ?></span>
									</a>
								</li>
								<?php
							}
							?>
						</ul>
						<div class="tab-content">
							<?php if (!empty($course->description)) { ?>
							<!-- Overview tab -->
							<div id="overview" class="tab-pane fade overview mt-25 <?php echo !empty($course->enrolled) ? '' : 'in active'; ?>">
								<div class="row">
									<div class="col-xs-12 overview__main">
										<h2 class="course-title mt-0">
											<?php echo $course->title;	?>
										</h2>
										<div class="tabs-longdesc">
											<?php echo $course->description; ?>
										</div>

										<?php if ($this->tjlmsparams->get('enable_tags') == 1 && !empty($course->course_tags->itemTags)) : ?>
										<hr class="hr hr-condensed"/>
										<div class="row">
											<div class="col-xs-12">
												<div class="mt-15">
													<?php
														$course->tagLayout = new FileLayout('course.tags', JPATH_SITE . '/components/com_tjlms/layouts');
														echo $course->tagLayout->render($course->course_tags->itemTags);
													?>
												</div>
											</div>
										</div>
										<?php endif; ?>
									</div>
									<!-- End overview-main -->
								</div>
							</div>
							<?php } ?>

							<!--course TOC-->
							<div id="tjlms_course_toc" class="tjlms_course_toc tab-pane fade <?php echo !empty($course->enrolled) || empty($course->description) ? ' in active' : ''; ?>">
								<?php
										echo $this->loadTemplate('toc');
								?>
							</div>
							<!--tjlms_course_toc ends-->

							<?php 
								if (!empty($this->onAftercourseContent))
								{
									?>
									<div id="discussions" class="tab-pane fade mt-25">
										<div class="row-fluid">
											<div class="courseComment">
												<?php
													echo $this->onAftercourseContent;
												?>
											</div>
											<hr class="hidden visible-xs visible-sm">
										</div>
									</div>
									<?php
								}
								?>
							<!-- Dicussions section ends-->
						</div>
					</div>
					<!-- End tabs -->
					</div>
					<?php

						if (!empty($courseblocksClass))
						{
							?>
							<div class="<?php echo $courseblocksClass; ?>">
							<?php
								if (($this->item->type == 1 && !$allowCreator) || ($this->item->type == 1 && $allowCreator && $course->created_by != $user->id))
								{
									//echo $this->loadTemplate('subplans');
								}
								echo $course_blocksHTML;
								?>
							</div>
						<?php
						}	?>
				</div>
			</div>
			<!-- End courseMainClass section -->
		</div>
		<!-- End row -->
	</div>
	<!-- End tjBs3 and tjlms-wrapper section -->
</div>
<!-- End main div -->
