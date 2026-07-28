<?php
/**
 * @package     Shika
 * @subpackage  com_tmt
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Uri\Uri;

HTMLHelper::_('behavior.keepalive');
HTMLHelper::_('bootstrap.tooltip');
HTMLHelper::_('jquery.framework');
HTMLHelper::_('bootstrap.renderModal', 'a.tjmodal');

if (JVERSION < '3.0')
{
	HTMLHelper::_('behavior.formvalidation');
}

$params         = ComponentHelper::getParams('com_tjlms');
$quiz_articleId = $params->get('quiz_articleId', '0', 'INT');

?>
<script type="text/javascript">
	Joomla.submitbutton = function(task){
		jQuery('#tmt_testpremise .btn').prop('disabled', true);
		Joomla.submitform(task);
	}

	jQuery(document).ready(function(){

		hideImage();

		<?php if($this->item->termscondi == 1){ ?>

			jQuery('.tmt-start-quiz').attr('disabled','disabled');

			jQuery('#terms').change(function()
			{
				if(this.checked)
				{
					jQuery('.tmt-start-quiz').removeAttr('disabled');
				}
				else
				{
					jQuery('.tmt-start-quiz').attr('disabled','disabled');
				}
			});
		<?php } ?>
	});
</script>

<div id="tmt_testpremise" class="tmt_testpremise mt-30">
	<div class="row">
		<div class="col-sm-12">
			<div class="tmt mb-20 br-0 quiz-card">
				<?php
				if ($this->item->description) : ?>
					<div class="tmt-quiz-desc">
						<h3 class="lesson-title my-0">
							<?php echo JText::_('COM_TMT_TEST_PREMISE_SHORT_DESCRIPATION');?>
						</h3>
						<p class="long_desc help-block">
							<?php
								if ($this->item->description)
								{
									if (strlen(strip_tags($this->item->description)) > 150 )
									{
										echo $this->tjlmshelperObj->html_substr(htmlentities($this->item->description), 0, 150) .
										'<a href="javascript:" class="r-more">' . JText::_("COM_TMT_TEST_DESC_MORE") . '</a>';
									}
									else
									{
										echo $this->tjlmshelperObj->html_substr(htmlentities($this->item->description), 0);
									}
								}
							?>
						</p>
						<div class="long_desc_extend long_desc_extend_more">
							<?php
								echo htmlentities($this->item->description) . '<a href="javascript:" class="r-less">' .
								JText::_("COM_TMT_TEST_DESC_LESS") . '</a>';
							?>
						</div>
					</div>
				<?php endif; ?>
				<!--row-mb-10-->
				<div class="row my-10 mx-0">
					<div class="quiz-format">
						<div>
<!--
								<i class="fa fa-question" aria-hidden="true"></i>
-->
								<?php echo JText::sprintf('COM_TMT_TEST_PREMISE_QUESTION_CNT', $this->item->test_questions); ?>	
						</div>
						<div>
								<?php if (!($this->item->gradingtype == 'feedback')) :?>
								
<!--
								<i class="fa fa-plus" aria-hidden="true"></i>
-->
								<?php echo JText::_('COM_TMT_TEST_PREMISE_TOTALMARKS') . $this->item->total_marks; ?>

								<?php endif; ?>
						</div>
<!--
						<div>
							<?php if (!($this->item->gradingtype == 'feedback')) :?>

							
								<i class="fa fa-check" aria-hidden="true"></i>
								<?php //echo JText::_('COM_TMT_TEST_PREMISE_PASSINGMARKS') . $this->item->passing_marks; ?>
							

							<?php endif; ?>
						</div>
-->

						<div>
<!--
								<i class="fa fa-clock-o" aria-hidden="true"></i>
-->
								<?php
									if($this->item->time_duration == 0 || $this->item->time_duration == '' ){
										echo JText::sprintf('COM_TMT_TEST_NO_TIME_LIMIT', $this->item->time_duration);
									}
									else{
									echo JText::sprintf('COM_TMT_TEST_PREMISE_TEST_TIME', $this->item->time_duration);
								} ?>	
						</div>
					</div>

				</div><!--/row-mb-10-->
				
				
				<div class="">
				<!-- show form/items if items found -->
					<form method="post" name="adminForm" id="adminForm" class="form-inline">
						<?php if($this->item->termscondi){ ?>
							<div class="col-sm-12 mb-20 text-center test-question__answers">
								<label class="input-label"><input type="checkbox" name="terms" id="terms" value="0">
								<?php
									echo JText::_('COM_TMT_TERM_CONDITION_TEXT');
								?>
									<span class="checkmark"></span>
								</label>
								<span>
								<?php 
									if ($quiz_articleId != 0)
									{
										$contenTable = Table::getInstance('content');
										$contenTable->load(array('id' => $quiz_articleId,'state' => '1'));
										 $links = Route::_('index.php?option=com_content&view=article&id=' . $quiz_articleId . '&catid=' .$contenTable->catid. '&tmpl=component');
										?>
										<a onclick="tjLmsCommon.loadPopup('<?php echo $links; ?>')" class="tjlms-override-modal tjmodal">
										<?php echo JText::_('COM_TMT_TERM_CONDITION_ARTICLE'); ?></a>
									<?php
									}
									?>
								</span>
							</div><!--col-sm-12-->
						<?php } ?>

						<?php
						$curr_date  = Factory::getDate()->Format(Text::_('COM_TMT_DATE_FORMAT_LONG_MYSQL'));
						?>
							<div id="bgrp">
								<?php
									if(!empty($this->item->attemptData) && $this->item->resume)
										{
												// Quiz has resume  support , so show already test
												if($this->item->attemptData->lesson_status == 'started' || $this->item->attemptData->lesson_status == 'incomplete')
												{

													if (!class_exists('TmtFrontendHelper')) { require_once JPATH_SITE . '/components/com_tmt/helper.php'; }
													$tmtFrontendHelper = new TmtFrontendHelper;
													$itemid = $tmtFrontendHelper->getItemId('index.php?option=com_tmt&view=test');

													$link = Uri::root() . 'index.php?option=com_tmt&view=test&id=' . $this->item->id . '&invite_id=' . $this->item->attemptData->id . '&Itemid=' . $itemid . '&cid=' . $this->item->courseId;

													$resumeLink = $link . '&page=' . $this->item->attemptData->current_position;
													?>

													
														<a type="button" class="btn btn-quiz btn-primary mr-10 mt-20 tmt-start-quiz" href="<?php echo $link; ?>">
															<?php echo JText::_('COM_TMT_BUTTON_START_TEST_FROM_BEGINING'); ?>
														</a>
													
														<a type="button" class="btn btn-quiz btn-primary mr-10 mt-20 tmt-start-quiz" href="<?php echo $resumeLink; ?>">
															<?php echo JText::_('COM_TMT_BUTTON_START_TEST_RESUME'); ?>
														</a>
													
													<?php
												}
											}
											else
											{	 ?>
												<button type="button" class="btn btn-quiz btn-primary mr-10 mt-20 tmt-start-quiz" onclick="Joomla.submitbutton('testpremise.startTest')">
														<?php echo JText::_('COM_TMT_BUTTON_START_TEST'); ?>
												</button>
											<?php
										}	?>
								
									<button type="button" class="btn btn-quiz mr-10 mt-20 btn-danger closeBtn" data-js-id="test-premise-close">
										<?php echo JText::_('COM_TMT_BUTTON_CANCEL_TEST'); ?>
									</button>

							</div>

						<input type="hidden" name="option" value="com_tmt" />
						<input type="hidden" name="view" value="testpremise" />
						<input type="hidden" name="task" value="" />
						<!--input type="hidden" name="resume" value="<?php echo $this->item->resume;?>" /-->
						<input type="hidden" name="course_id" value="<?php echo $this->item->courseId;?>" />
						<input type="hidden" name="attempt" value="<?php echo $attempt;?>" />
						<input type="hidden" name="lesson_id" value="<?php echo $this->item->lesson_id;?>" />
						<input type="hidden" name="id" value="<?php echo $this->item->id;?>" />
						<?php echo HTMLHelper::_('form.token'); ?>
					</form>
				</div><!--row-->
				<!--footer-->	
			</div>
			
			<div class="quiz-card-alert">
				<div class="alert alert-info">
				<?php if($this->item->resume){ ?>
					<p>
						<?php echo JText::_('COM_TMT_TEST_PREMISE_RESUME_ALLOWED_MSG'); ?>
					</p>
						<?php }
						else{ ?>
					<p>
						<i class="fa fa-exclamation-triangle"></i>
						<?php echo JText::_('COM_TMT_TEST_PREMISE_RESUME_NOT_ALLOWED_MSG'); ?>
						<?php } ?>
					</p>
				</div>
			</div>
			
		</div>
	</div>
</div><!--tmt_testpremise-->
