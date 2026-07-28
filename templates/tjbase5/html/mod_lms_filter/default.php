<?php
/**
 * @package LMS shika
 * @subpackage  mod_lms_filter
 * @copyright Copyright (C) 2009 2014 Techjoomla, Tekdi Technologies Pvt. Ltd. All rights reserved.
 * @license GNU GPLv2 <http://www.gnu.org/licenses/old-licenses/gpl-2.0.html>
 * @link     http://www.techjoomla.com
 */

// No direct access.
defined('_JEXEC') or die();

use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;

$options['relative'] = true;
JHtml::_('stylesheet', 'mod_lms_filter/style.css', $options);
JHtml::_('script', 'mod_lms_filter/script.js', $options);

$layout = JFactory::getApplication()->input->get('layout', '', 'STRING');
$filterClass = '';
$input = JFactory::getApplication()->input;
$courses_to_show = $input->get('courses_to_show', 'all', 'STRING');

?>
<div class="<?php echo COM_TJLMS_WRAPPER_DIV; ?> pt-20">
	<form name="adminForm" id="adminForm" class="form-validate custom-form-style">
		<div class="col-xs-12 col-sm-10 pd-0">
			<button type="button" class="btn hasTooltip btn-primary hidden-md hidden-lg mr-5 pull-right mb-5"
										title="<?php echo Text::_('JSEARCH_FILTER_CLEAR'); ?>"
										onclick="tjlmsfilter.reset();this.form.submit();">
			<i class="fa fa-close mr-5"></i><?php //echo Text::_('JSEARCH_FILTER_CLEAR'); ?>
			</button>
			<div id="filter-bar">
				<?php if ($params->get('search',1) == 1) : ?>

					<?php $filterClass = ($mod_filter->search) ? 'filterActive' : ''; ?>

					<div class="filter_search d-inline-block valign-top mb-10 col-xxs-12 pr-5">

						 <div class="input-group <?php echo $filterClass;?> pull-left" data-id="filter-search">
							<input type="text" name="filter_search" id="filter_search"
							placeholder="<?php echo JText::_('MOD_LMS_FILTER_FILTER_SEARCH_DESC_COURSES'); ?>"
							value="<?php echo htmlspecialchars($mod_filter->search, ENT_COMPAT, 'UTF-8'); ?>"
							class="hasTooltip form-control" title="<?php echo JText::_('JSEARCH_FILTER'); ?>"/>

							<span class="d-table-cell valign-middle filter-search-btn">
								<button type="submit" class="btn hasTooltip btn-custom-small"
								title="<?php echo JText::_('JSEARCH_FILTER_SUBMIT'); ?>">
									<i class="fa fa-search"></i>
								</button>
							</span>
						</div><!-- /input-group -->

					</div>
				<?php endif; ?>

					<?php if ($params->get('course_type',1) == 1) : ?>
					<?php
						$typeoptions   = array();
						$typeoptions[] = JHtml::_('select.option','-1',JText::_('MOD_LMS_FILTER_ALL_COURSE_TYPE'));
						$typeoptions[] = JHtml::_('select.option','0',JText::_('MOD_LMS_FILTER_ALL_COURSE_TYPE_FREE'));
						$typeoptions[] = JHtml::_('select.option','1',JText::_('MOD_LMS_FILTER_ALL_COURSE_TYPE_PAID'));

						$filterClass = ($mod_filter->course_type != -1) ? 'filterActive' : '';
					?>

					<div data-id="filter-type" class="d-inline-block valign-top mb-10 col-xxs-12 <?php echo $filterClass; ?> px-5">
							<?php
							echo JHtml::_('select.genericlist', $typeoptions, "course_type", 'class="input-small form-control"  size="1"
								onchange="this.form.submit();" name="course_type"',"value", "text",$mod_filter->course_type);
							?>
					</div>
				<?php endif; ?>

				<?php
				if ($params->get('category',1) == 1): ?>
					<?php
						$options   = array();
						$options[] = JHtml::_('select.option', '0', JText::_('MOD_LMS_FILTER_SELECT_CATEGORY'));

						foreach($cats as $cat)
						{
							$options[] = JHtml::_('select.option', $cat->value, $cat->text);
						}

						$filterClass = ($mod_filter->category_filter != 0) ? 'filterActive' : '';
					?>
					<div data-id="filter-category" class="d-inline-block valign-top mb-10 col-xxs-12 <?php echo $filterClass; ?> px-5">
						<?php

						echo JHtml::_('select.genericlist', $options, "course_cat", 'class="form-control" size="1"
						onchange="this.form.submit();" name="category_filter"',"value", "text",$mod_filter->category_filter);
						?>
					</div>
				<?php endif; ?>

				<?php

				$resetClass="col-xxs-12";

				if ($params->get('creator', 0) == 1): ?>
					<?php

						$resetClass = "col-xxs-12";

						$courseCreatorsOption   = array();
						$courseCreatorsOption[] = JHtml::_('select.option', '0', JText::_('MOD_LMS_FILTER_SELECT_COURSE_CREATOR'));
						$courseCreatorsOption = array_merge($courseCreatorsOption, $courseCreators);

						$filterClass = ($mod_filter->creator_filter != 0) ? 'filterActive' : '';
					?>
					<div data-id="filter-author" class="d-inline-block valign-top mb-10 <?php echo $resetClass;?> <?php echo $filterClass; ?> px-5">
							<?php
								echo JHtml::_('select.genericlist', $courseCreatorsOption, "creator_filter", 'class="input-medium form-control" size="1"
										onchange="this.form.submit();"', "value", "text", $mod_filter->creator_filter);
							?>
					</div>
				<?php endif; ?>

				<?php
				if ($params->get('course_status', 0) == 1):
						$resetClass="col-xxs-12";
						$courseStatusOptions   = array();
						if ($courses_to_show == 'enrolled')
						{
							$courseStatusOptions[] = JHtml::_('select.option','0',JText::_('MOD_LMS_FILTER_ENROLL_COURSE_STATUS'));
						}
						else
						{
							$courseStatusOptions[] = JHtml::_('select.option','0',JText::_('MOD_LMS_FILTER_ALL_COURSE_STATUS'));
							$courseStatusOptions[] = JHtml::_('select.option','enrolledcourses',JText::_('MOD_LMS_FILTER_ENROLL_COURSE_STATUS'));
						}

						$courseStatusOptions[] = JHtml::_('select.option','completedcourses',JText::_('MOD_LMS_FILTER_COMPLETE_COURSE_STATUS'));
						$courseStatusOptions[] = JHtml::_('select.option','incompletedcourses',JText::_('MOD_LMS_FILTER_INCOMPLETE_COURSE_STATUS'));

						$filterClass = ($mod_filter->course_status != '') ? 'filterActive' : '';
					?>

					<div data-id="filter-course-status" class="d-inline-block valign-top mb-10 <?php echo $resetClass;?> <?php echo $filterClass; ?> px-5">
							<?php
							echo JHtml::_('select.genericlist', $courseStatusOptions, "course_status", 'class="input-medium form-control"  size="1"
								onchange="this.form.submit();" name="course_status"',"value", "text",$mod_filter->course_status);
							?>
					</div>
				<?php endif; ?>
				<?php
				if ($params->get('filter_tag', 0) == 1): ?>
					<?php
						$options   = array();
						$options[] = HTMLHelper::_('select.option','0',Text::_('MOD_LMS_FILTER_SELECT_TAG'));

						foreach ($tags as $tag)
						{
							$options[] = HTMLHelper::_('select.option', $tag->id, $tag->title);
						}

						$filterClass = ($mod_filter->filter_tag != 0) ? 'filterActive' : '';
					?>
					<div data-id="filter-tag" class="d-inline-block valign-top mb-10 <?php echo $filterClass; ?>">
						<?php
						echo HTMLHelper::_('select.genericlist', $options, "filter_tag", 'class="" size="1"
						onchange="this.form.submit();" name="filter_tag"',"value", "text",$mod_filter->course_tag_filter);
						?>
					</div>
				<?php endif; ?>

					<div class="filter_search d-inline-block valign-top mb-10 text-center <?php echo $resetClass;?> pr-5 hidden-xs hidden-sm">
						<button type="button" class="btn hasTooltip btn-primary"
										title="<?php echo JText::_('JSEARCH_FILTER_CLEAR'); ?>"
										onclick="tjlmsfilter.reset();this.form.submit();">
							<i class="fa fa-close"></i>
						</button>
					</div>
			</div>
		</div>
		
		<div class="col-xs-12 col-sm-2 text-right">

			<?php if ($params->get('pagination', 1) == 1):
					JLoader::import('joomla.application.component.model');
					JLoader::import('courses', JPATH_SITE . '/components/com_tjlms/models');
					$coursesModel = JModelLegacy::getInstance('courses', 'TjlmsModel');
					$coursesModel->pagination = $coursesModel->getPagination();
				?>
				<div class="d-inline-block valign-top">
						<div class="hidden-xs btn-group">
	<!--
							<label for="limit" class="element-invisible">
								<?php echo JText::_('COM_TJLMS_SEARCH_SEARCHLIMIT_DESC'); ?>
							</label>
	-->
							<?php echo $coursesModel->pagination->getLimitBox(); ?>
						</div>
				</div>
			<?php endif; ?>
		</div>

		<div class="clearfix"></div>
	</form>
</div>
<script>
tjlmsfilter.init();

</script>
