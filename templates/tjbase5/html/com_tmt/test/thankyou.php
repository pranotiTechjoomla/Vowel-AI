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
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Plugin\PluginHelper;

HTMLHelper::_('bootstrap.renderModal', 'a.modal');
HTMLHelper::_('bootstrap.tooltip');
HTMLHelper::_('jquery.framework');
HTMLHelper::_('behavior.keepalive');
HTMLHelper::_('behavior.formvalidator');

$app       = Factory::getApplication();
$document  = Factory::getDocument();
$course_id = $app->input->get('course_id', '0', 'int');

$options['relative'] = true;
HTMLHelper::stylesheet('com_tjlms/jlike.css', $options);
HTMLHelper::stylesheet('/templates/tjbase5/assets/custom/css/custom.css');
?>

<div id="tmt_test" class="test-thankyou tjBs3 tmt_test tmt_test--thankyou">
	<div id="jlikeToolbar" class="container-fluid fixed-top">
		<div class="row">
			<div id="jlikeToolbar_content">
				<div class="tmt-cross-container valign-top pull-right">
					<span data-js-attr="jlikeToolbar-close" class="toolbar_buttons closeBtn border-0" data-js-id='test-premise-close'>
						<img src="<?php echo Uri::root();?>templates/tjbase5/assets/custom/images/assets/cancel.svg">
						<!--<div class="small hidden-xs mt-5">Close</div>-->
					</span>
				</div>
			</div>
		</div>
	</div>
	<div class="container thankyou__content" data-js-id="thankyou-container">
		<div class="row">
			<div class="col-xs-12">
				<div class="quiz-card">
					<div>						
							<h3 class="thankyou__heading mt-10 mb-20">
								<?php
								if ($this->item->gradingtype == 'quiz')
								{
									echo Text::sprintf('COM_TMT_TEST_APPEAR_MSG_THANK_YOU_QUIZ', $this->item->title);
								}
								elseif ($this->item->gradingtype == 'exercise' && $this->item->attempt['lesson_status'] == 'AP')
								{
									echo Text::sprintf('COM_TMT_TEST_APPEAR_MSG_THANK_YOU_EXERCISE', $this->item->title);
								}
								elseif ($this->item->gradingtype == 'feedback' && $this->item->attempt['lesson_status'] == 'completed')
								{
									echo Text::_('COM_TMT_TEST_APPEAR_MSG_THANK_YOU_FEEDBACK');
								}
								?>
							</h3>

							<?php
							if ($this->item->attempt['lesson_status'] == 'AP')
							{
							?>
								<h4 class="m-5"> <?php echo Text::_('COM_TMT_TEST_SUBMIT_FOR_ASSESSEMENT'); ?> </h4>
							<?php
							}
							elseif (($this->item->attempt['lesson_status'] == 'incomplete' ||
								$this->item->attempt['lesson_status'] == 'started') && $this->item->resume == 1)
							{
							?>
								<h4 class="m-5"> <?php echo Text::_('COM_TMT_TEST_DRAFT_MSG'); ?> </h4>

							<?php
							}
							?>
					</div>

					<div class="after-enroll resume-module">
						<?php
						if (($this->item->attempt['lesson_status'] == 'passed' || $this->item->attempt['lesson_status'] == 'failed' )
							&& $this->item->gradingtype == 'quiz' && $this->item->isObjective == 1)
						{
							?>

<!--
							<div class="row mt-10">
								<div class="col-sm-12 col-xs-12">
									<div class="center tmt-yourscore">
										<h4>
										<?php echo Text::sprintf(
											'COM_TMT_TEST_APPEAR_SCORE_TAKEN',
											'<span class="brown-text font-bold"> ' . $this->item->attempt['score'] . '</span>',
											'<span class="brown-text font-bold">' . $this->item->total_marks
											) . '</span>'; ?>
										</h4>
									</div>
								</div>
							</div>
							<hr class="my-10">
							<div class="row mt-10">
								<div class="col-sm-12 col-xs-12">
									<div class="center tmt-passing-score">
										<h4>
										<?php echo Text::sprintf('COM_TMT_TEST_APPEAR_TEST_PASSING_SCORE',
										'<span class="brown-text font-bold"> ' . $this->item->passing_marks . '</span>',
										'<span class="brown-text font-bold"> ' . $this->item->total_marks
										) . '</span>'; ?>
										</h4>
									</div>
								</div>
							</div>
							<hr class="my-10">
-->
							<div class="mt-10">
								<div class="">
									<h4>
										<?php
										if ($this->item->attempt['lesson_status'] == 'passed')
										{
											?>
											<div class="tmt-test-heading mb-25">
											<?php echo Text::sprintf('COM_TMT_TEST_APPEAR_RESULT_PASS_USER_MSG', ucfirst(Factory::getUser($this->item->attempt['user_id'])->name));?>
											</div>
<!--
											<hr class="my-10">
-->
											<span title="Completed" class="lesson-progress-mask lesson-complete fs-13">
												<img alt="lesson_progress" class="hidden" src="<?php echo Uri::root(true).'/media/com_tjlms/images/default/icons/complete.png';?>" >
											</span>
											<span class="">
												<?php echo Text::sprintf('COM_TMT_TEST_APPEAR_TEST_PASSING_MSG')?>
											</span>

										<?php
										}
										else
										{
											?>
										<div class="tmt-test-heading mb-25">
											<?php echo Text::sprintf('COM_TMT_TEST_APPEAR_RESULT_FAIL_USER_MSG', ucfirst(Factory::getUser($this->item->attempt['user_id'])->name));?>
										</div>
<!--
										<hr class="my-10">
-->
										<span title="Failed" class="lesson-progress-mask lesson-complete fs-13">
											<img alt="lesson_progress" class="hidden" src="<?php echo Uri::root(true).'/media/com_tjlms/images/default/icons/failed.png';?>" >
										</span>
										<span class="">
												<?php echo Text::sprintf('COM_TMT_TEST_APPEAR_TEST_FAILING_MSG')?>
										</span>

										<?php
										}
									?>
									</h4>
								</div>
							</div>

						<?php
						}

						?>

						<div class="">
						<?php
						if (($this->item->attempt['lesson_status'] == 'passed' || $this->item->attempt['lesson_status'] == 'failed' )
							&& $this->item->gradingtype == 'quiz' && $this->item->isObjective == 1)
						{
							?>

<!--
								<div class="col-xs-12">
									<small>Marks</small>
								</div>
-->
								<?php
									$scorePercentage = round($this->item->attempt['score'] * 100 / $this->item->total_marks, 2);
								 ?>
<!--
								<div class="col-xs-9 col-sm-6">
									<div class="progress un-course-progress my-10">
										<div class="progress-bar progress-bar-success progress-bar-striped" role="progressbar" aria-valuenow="<?php echo $scorePercentage; ?>" aria-valuemin="0" aria-valuemax="100" style="width: <?php echo $scorePercentage; ?>%">
										</div>
									</div>
								</div>
-->

								<div>
									<h4 class="tmt-yourscore">
										<?php echo Text::sprintf('COM_TMT_TEST_APPEAR_SCORE_TAKEN','<span class="brown-text font-bold"> '.$this->item->attempt['score'].'</span>','<span class="brown-text font-bold">'. $this->item->total_marks).'</span>'; ?>
									</h4>
								</div>
								<?php
							}
							?>

<!--
								<div class="col-xs-12">
									<small>Questions</small>
								</div>
-->
								<?php
								//	$scorePercentage = round($this->item->attempt['score'] * 100 / $this->item->total_marks, 2);
								 ?>
								<!-- Dummy content for progress bar represntation -->
<!--
								<div class="col-xs-9 col-sm-6">
									<div class="progress un-course-progress my-10">
										<div class="progress-bar progress-bar-success progress-bar-striped" role="progressbar" aria-valuenow="<?php echo $scorePercentage; ?>" aria-valuemin="0" aria-valuemax="100" style="width: <?php echo $scorePercentage; ?>%">
										</div>
									</div>
								</div>
-->

<!--
								<div class="result-right-block">
								<?php
								if (isset($this->item->attempted_count) && isset($this->item->q_count) && ($this->item->q_count > 0))
								{
									$question_progress = ( 100 * $this->item->attempted_count ) / $this->item->q_count;
								}
								?>
								<div aria-valuenow="<?php echo $question_progress;?>">
									<p class="progress_bar_text">
										<?php
											if( isset($this->item->attempted_count) && isset($this->item->q_count) && ($this->item->q_count > 0) )
											{
											echo Text::sprintf('COM_TMT_TEST_APPEAR_ATTEMPTED_OF', '<span class="brown-text font-bold">'. $this->item->attempted_count .  '</span>', '<span class="brown-text font-bold">' . $this->item->q_count .'</span>');
											}
										?>
									</p>
								</div>

								<?php if($this->item->time_duration) : ?>
									<div class="col-xs-12">
										<small>Time</small>
									</div>

									<?php
										$spentTimePercentage = round($this->item->attempt['time_spent'] * 100 / ($this->item->time_duration * 60), 2);
									 ?>

									<div class="col-xs-9 col-sm-6">
										<div class="progress un-course-progress my-10">
											<div class="progress-bar progress-bar-success progress-bar-striped" role="progressbar" aria-valuenow="<?php echo $spentTimePercentage; ?>" aria-valuemin="0" aria-valuemax="100" style="width: <?php echo $spentTimePercentage; ?>%">
											</div>
										</div>
									</div>
								<?php endif; ?>
									<div class="col-xs-12">
									<?php if ($this->time_taken_format): ?>
										<span><?php echo Text::_('COM_TMT_TEST_APPEAR_TIME_TAKEN');?>&nbsp;:&nbsp;</span>
										<span class="brown-text font-bold">
											<?php echo $this->time_taken_format; ?>
										</span>
									<?php endif; ?>
									</div>

							</div>

							-->
						</div><!--row-->

					</div><!--panel-body-->

					<?php
						PluginHelper::importPlugin('tjlmsthankyoupage');
						$pageContent = Factory::getApplication()->triggerEvent('getThankYouPageContent', array($this->course, $this->lesson, $this->item, $this->mediaLib, $this->testState, $this->state, $this->time_taken_format, $this->tjlmsparams));

						if (!empty($pageContent))
						{
							foreach ($pageContent as $content)
							{
								?>
								<div class="summary-cover">
								<?php
								echo $content;
								?>
								</div>
							<?php
							}
						}
						?>
				<?php
				if ($this->item->isObjective == 1 && $this->item->gradingtype == 'quiz' && $this->item->answer_sheet == 1 && ($this->item->attempt['lesson_status'] == 'passed' || $this->item->attempt['lesson_status'] == 'failed'))
				{
				?>
					<div class="mt-20">
						<div class="row">
							<div class="col-sm-12 col-xs-12">
								<p class="font-bold">
								<?php// echo Text::sprintf('COM_TMT_TEST_APPEAR_VIEW_ANSWERPAPER_MSG'); ?>
								</p>
							</div>

							<div class="col-sm-12 col-xs-12">
<!--
								<a class="btn btn-quiz btn-primary  com_tmt_button br-0" data-js-id="test-premise-close">
									Done
								</a>
-->

								<?php //$link = Route::_('index.php?option=com_tmt&view=answersheet&tmpl=component&id=' . $this->item->id . '&ltId=' . $this->item->attempt['invite_id'] . '&candid_id=' . $this->item->attempt['user_id'] . '&course_id=' . $course_id, false); ?>
								<?php $link = 'index.php?option=com_tmt&view=answersheet&tmpl=component&id=' . $this->item->id . '&ltId=' . $this->item->attempt['invite_id'] . '&candid_id=' . $this->item->attempt['user_id'] . '&course_id=' . $course_id; ?>

								<button class="small btn btn-primary" onclick="openReviewButton('<?php echo $link;?>');return false;" target="_blank">
										<?php echo Text::_('COM_TMT_TEST_APPEAR_VIEW_ANSWERPAPER'); ?>
								</button>
							</div>

							<?php
							if (!empty($this->lesson->no_of_attempts) && isset($this->lessonTrackDetails->attempt))
							{
								if ($this->lessonTrackDetails->attempt >= $this->lesson->no_of_attempts)
								{
									?>
									<div class="col-xs-12 text-center">
										<p class="font-bold">
										<?php echo Text::_('COM_TMT_TEST_ATTEMPTS_EXHAUSTED'); ?>
										</p>
									</div>
									<?php
								}
								elseif ($this->lessonTrackDetails->attempt < $this->lesson->no_of_attempts)
								{
									?>
									<div class="col-xs-12 text-center">
										<p class="font-bold">
										<?php echo Text::sprintf('COM_TMT_TEST_ATTEMPTS_LEFT', ($this->lesson->no_of_attempts - $this->lessonTrackDetails->attempt)); ?>
										</p>
									</div>
									<?php
								}
							}
							?>

						</div>
					</div><!--panel-footer-->
				<?php
				}
				?>
				</div><!--panel-info-->
			</div><!--col-sm-6-->
		</div><!--row-->

	</div><!--container-fluid-->
</div><!--main-->
<script>
jQuery(document).ready(function(){

	jQuery(window).on('resize',function(){
		setContentPadding();
	})

	function setContentPadding(){
		jQuery('[data-js-id="thankyou-container"]').css('padding-top', jQuery('div#jlikeToolbar').height() + 10);
		jQuery('[data-js-id="thankyou-container"]').css('padding-bottom', jQuery('div#jlikeToolbar_bottom').height() + 5);
	};

	setContentPadding();

	if (window.history && window.history.pushState)
	{
		jQuery(window).on('popstate', function()
		{
			var hashLocation = location.hash;
			var hashSplit    = hashLocation.split("#!/");
			var hashName     = hashSplit[1];

			if (hashName !== '')
			{
				var hash = window.location.hash;

				if (hash === '')
				{
					window.location="<?php echo $this->courseDetailsUrl;?>";
					return false;
				}
			}
		});

		window.history.pushState('thankyou', null, './#thankyou');
	}
});

var oldWindow;

function openReviewButton(rlink)
{
	closeOldWindow();

	if (jQuery(window).width() < 768) {
		var wwidth = jQuery(window).width();
		var wheight = jQuery(window).height();
		SqueezeBox.open(rlink, {
			handler: 'iframe',
			size: {x: wwidth, y: wheight},
			/*iframePreload:true,*/
			sizeLoading: { x: wwidth, y: wheight },
		});
	}
	else
	{
		oldWindow = window.open(rlink, 'mywin', 'left=20,top=20,width=1200,height=800,toolbar=1,resizable=0');
	}
}

function closeOldWindow(){
	if(typeof oldWindow != 'undefined'){
		oldWindow.close();
	}
}
window.onunload = closeOldWindow;
</script>

<script type="text/javascript">
	<?php
	$document->addScriptDeclaration(
		"
		let returnUrl = '" . $this->courseDetailsUrl . "';

		if(jQuery(window).width() < 768)
		{
			returnUrl+='&b=1';
		}
		
		let TestObj = new TMT.UI.TestUI('" . $this->item->id . "', '" . $this->item->attempt['invite_id'] . "');
		TestObj.setLessonLaunchType('" . $this->launch_lesson_full_screen . "');
		TestObj.setCourseUrl(returnUrl);
		TestObj.pageCloseActions();
		"
	);
	?>

	window.onload = function()
	{
		var btnRelease = document.getElementById('<%= btnRelease.ClientID %>');

		// Find the button set null value to click event and alert will not appear for that specific button
		function setGlobal()
		{
			window.onbeforeunload = null;
		}

		jQuery(btnRelease).click(setGlobal);

		// Alert will not appear for all links on the page
		jQuery('a').click(function() {
			window.onbeforeunload = null;

		});

		let returnUrl = "<?php echo $this->courseDetailsUrl;?>";

		if(jQuery(window).width() < 768)
		{
			returnUrl+='&b=1';
		}

		//	Refresh or Back from the TestScorePage, It will redirect to course page.
		window.onbeforeunload = function(){
			window.setTimeout(function () { window.location =returnUrl;}, 10);
			window.onbeforeunload = null;
		}
	};
</script>
