<?php
/**
 * @version     1.0.0
 * @package     com_tjlms
 * @copyright   Copyright (C) 2014. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 * @author      Aniket <aniket_c@tekdi.net> - http://www.techjoomla.com
 */
// no direct access
defined('_JEXEC') or die;
?>

<!--test_section-->
<div class="test_section <?php echo ($section->state) ? 'published' : 'unpublished';?> <?php echo (!$section->id) ? 'forclone d-none' :'';?>" data-js-unique="<?php echo $this->item->id . "_" .$section->id;?>" id="test_section_<?php echo $section->id;?>" data-js-id="test-section" data-js-itemid="<?php echo $section->id;?>">
	<div class="accordion br-0">
		<div class="accordion-group br-0">
			<!--accordian-heading-->
			<div class="accordion-heading bg-faded test_section__header" data-js-id="section-header" aria-expanded="false">
				<!--accordian-toggle-->
				<div class="accordion-toggle" data-toggle="collapse" data-target="#collapse_<?php echo $section->id;?>">
					<!--row-fluid-->
					<div class="row-fluid">
					<!--span6-->
						<div class="span6 pt-5">
							<i class="icon-menu sectionSortingHandler valign-middle non-accordian" title="Sort this Section"></i>
							<span class="font-bold" data-js-id="section-title"><?php echo $section->title;?></span>
							<span data-js-attr="action-edit-title">
								<i class="fa fa-pencil fa-2" aria-hidden="true"></i>
							</span>
						</div><!--/span6-->
						<!--span3-->
						<div class="span3 pt-5">
							<!--STATE MODULE BUTTON-->
							<span class="test-section__header_questions d-inline-flex">
								<label class="font-bold"><?php echo JText::_("COM_TMT_SECTION_LABEL_QUESTIONS");?></label>
								<span class="font-bold" data-js-id="questions"><?php echo $section->qcnt;?></span>
							</span>
							<?php if ($this->gradingtype == 'quiz') : ?>
								<span class="seperator"> | </span>
								<span  class="test-section__header_marks d-inline-flex">
									<label class="font-bold"><?php echo JText::_("COM_TMT_SECTION_LABEL_MARKS");?></label>
									<span class="font-bold" data-js-id="marks"><?php echo $section->marks;?></span>
								</span>
							<?php endif; ?>
						</div><!--/span3-->
						<!--span3-->
						<div class="span3 pt-5 text-right">
							<!--STATE MODULE BUTTON-->
							<a class="test-section__header-edit-action hide"  title="<?php echo ($section->state == 0) ? JText::_('COM_TMT_TEST_PUBLISH_SECTION') : JText::_('COM_TMT_TEST_UNPUBLISH_SECTION'); ?>" data-js-id="change-section-state">
								<i class="non-accordian <?php echo ($section->state == 1) ? 'icon-publish' : 'icon-unpublish';?>" data-js-id="section-state-icon"></i>
								<input type="hidden" data-js-id="section-state" value="<?php echo $section->state;?>">
							</a>
							<!--DELETE MODULE BUTTON-->
							<a class="test-section__header-edit-action hide non-accordian" title="<?php echo JText::_('COM_TJLMS_SECTION_DELETE'); ?>" data-js-id="delete-section">
								<span class="non-accordian icon-trash"></span>
							</a>
							<i class="fa" data-jstoggle="collapse" aria-hidden="true"></i>
						</div><!--/sapn3-->
					</div><!--row-fluid-->

				</div><!--/accordian-toggle-->
			</div><!--accordian-heading-->

			<div class="row-fluid hide" data-js-id="section-edit-form">
				<?php 
					require_once JPATH_ROOT . '/libraries/techjoomla/common.php';
					$tjcommon = new TechjoomlaCommon();
					$sectionEditlayout = $tjcommon->getViewpath('com_tmt','test','sectioncreate','ADMIN','ADMIN');

					ob_start();
					include($sectionEditlayout);
					$sectionEditHtml = ob_get_contents();
					ob_end_clean();
					echo $sectionEditHtml;
				?>
			</div>
			
			<div id="collapse_<?php echo $section->id;?>" class="accordion-body lessons-module collapse in" data-js-id="panel-collapse">
				<div class="accordion-inner">
						<?php
							$this->unique = $this->item->id . "_" .$section->id;
						?>
					<?php if ($this->gradingtype == 'quiz'): ?>
					<div data-js-attr="set-options">
					<?php
						$forDynamic = 1;

						// Load all default answer-templates
						$path = JPATH_ADMINISTRATOR. '/components/com_tmt/views/test/tmpl/dynamicrules.php';
						ob_start();
						include($path);
						$html = ob_get_contents();
						ob_end_clean();
						echo $html;
					?>
					</div>
				<?php endif; ?>

					<div data-js-id="questions_container" class="questions_container">
						<?php

							foreach($section->questions as $que)
							{
								$displayData = (array) $que;
								$displayData['showQueSort'] = ($this->item->type == "set") ? "0" : "1";
								$displayData['gradingtype'] = $this->item->gradingtype;
								$displayData['canDeleteQ'] = ($maxattempt > 0) ? 0 : 1;

								// Load all default answer-templates
								$path = JPATH_ADMINISTRATOR. '/components/com_tmt/layouts/questionrowhtml.php';
								ob_start();
								include($path);
								$html = ob_get_contents();
								ob_end_clean();
								echo $html;

							}
						?>
					</div>

					<div class="row-fluid my-10 questionbtn-group" id="toolbar" data-js-attr="plain-options">
						<div class="text-right justify-content-end" id="questions_btns">

						<?php
						$linkAppend =  "&tmpl=component&gradingtype=" . $this->gradingtype;
						?>
						<?php if( $this->questions_count){ ?>
							<?php
								$link = JRoute::_("index.php?option=com_tmt&view=questions&layout=modal". $linkAppend);
							?>
								<a class="btn mr-5" onclick="tmt.section.openQuestionPopups(this)" data-js-link="<?php echo $link?>">
									<span class="icon-filter"></span>
									<?php echo JText::_( 'COM_TMT_FORM_TEST_ADD_QUESTIONS' ); ?>
								</a>
							<?php $link = JRoute::_("index.php?option=com_tmt&view=test&layout=dynamicrules" .$linkAppend);?>
								<a class="btn mr-5" onclick="tmt.section.openQuestionPopups(this);" data-js-link="<?php echo $link?>" href="#">
									<span class="icon-question"></span>
									<?php echo JText::_( 'COM_TMT_FORM_TEST_AUTO_GENERATE_QP' ); ?>
								</a>
						<?php } ?>
							<?php $link = JRoute::_("index.php?option=com_tmt&view=question&layout=edit".( isset($this->addquiz) ? "&addquiz=1" : "" ) . $linkAppend  . "&target=section"); ?>
								<a class="btn mr-5" onclick="tmt.section.openQuestionPopups(this)" data-js-link="<?php echo $link?>">
									<span class="icon-plus-circle"></span>
									<?php echo JText::_( 'COM_TMT_FORM_TEST_ADD_QUESTION' ); ?>
								</a>
						</div><!--questions_btns-->
					</div><!--row-fluid-->
				</div>
			</div>
		</div>
	</div>
</div><!--/test_section-->



