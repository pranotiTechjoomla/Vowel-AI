<?php
/**
 * @version    SVN: <svn_id>
 * @package    Tjlms
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2015 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later.
 */

// no direct access
defined( '_JEXEC' ) or die( 'Restricted access' );
/*layout for Image & text ads only (ie. title & img & decrip)
this will be the default layout for the module/zone
*/
jimport('joomla.html.html');
jimport('joomla.utilities.string');

?>
<?php
$donotshowtrackvar	=	"";
if($this->trackCourse == 0)
	$donotshowtrackvar	=	"style='display:none'";
?>

<div class="tjlms-course-toc pt-10">
	<?php
	if ($this->lesson_count == 0)
		{
		?>
			<div class="alert alert-warning">
				<?php echo Text::_('TJLMS_NO_LESSON_PRESENT'); ?>
			</div>
		<?php
		}
	?>

<?php
// $module_count = 0;
$modules_data = $this->item->toc; ?>

<div class="panel-group" id="accordion">

<?php foreach ($modules_data as $module_data)
{
		if ($this->modules_present > 1 && !empty($module_data->lessons))
		{
		?>
		<div class="panel panel-default relative" id="modlist_<?php echo $module_data->id;?>">
			<div class="cursor-pointer collapsed panel-heading border-0" data-jstoggle="collapse"
			data-target="#collapse_<?php echo $module_data->id;?>" aria-expanded="false">
				<h5 class="panel-title accordion-toggle">
					<a class="d-inline-block">
						<span><?php echo $module_data->name; ?></span>
					</a>
				</h5>
			</div>
			<div id="collapse_<?php	echo $module_data->id;?>" class="panel-collapse collapse">
				<div class="panel-body lessons-module">

			<?php
		}
				$report_link = 'index.php?option=com_tjlms&view=reports&layout=attempts&tmpl=component&course_id=' . $this->item->id;

				foreach($module_data->lessons as $m_index => $m_lesson)
				{
					$icon = JUri::root(true) . '/media/com_tjlms/images/default/icons/';
					$multi_scorm	=	0;
					$hovertext = $m_lesson->format;
					$hovertitle = " title='" . JText::_('COM_TJLMS_LAUNCH_LESSON_TOOLTIP') . "'";
					$lessonTitleClass = 'col-xs-9';

					if ($hovertext == 'tmtQuiz'):
						$hovertext = 'quiz';
						$hovertitle=" title='" . JText::_("COM_TJLMS_LAUNCH_QUIZ_TOOLTIP") . "'";

					endif;

					// Check id uploaded scorm is multi scorm
					if(isset($m_lesson->scorm_toc_tree) && !empty($m_lesson->scorm_toc_tree)):
						$multi_scorm	=	1;
					endif;

					if ($multi_scorm != 1):

						/*LANUCH button
						 * hovertitle  = POpover content
						 * disabled = if user has no access disable this
						 * active_btn_class = styling
						 * onclick =  Javscript
						 * lock_icon = for prerequisites
						 * */
						$disabled = $lock_icon = $launchButton = '';
						$active_btn_class = 'btn-small btn-primary tjlms-btn-flat';

						$lessonUrl = "index.php?option=com_tjlms&view=lesson&lesson_id=" . $m_lesson->id . "&tmpl=component";
						$lessonUrl .= "&cid=" .$this->course_id;

						$lesson_url = $this->tjlmshelperObj->tjlmsRoute($lessonUrl, false);

						$onclick=	"open_lessonforattempt('" . addslashes(htmlspecialchars($lesson_url)) . "','" . $this->launch_lesson_full_screen ."');";

						$usercanAccess = $this->lessonModel->canUserLaunch($m_lesson->id, $this->oluser_id);

						if ($usercanAccess['access'] == 1)
						{
							$hovertitle = '';
							$active_btn_class = 'btn-small btn-primary pull-right';

							if ($m_lesson->format != "tmtQuiz")
							{
								$plg_type = 'tj' . $m_lesson->format;
								$format_subformat = !empty($m_lesson->sub_format) ? explode('.', $m_lesson->sub_format) : '';
								$plg_name = isset($format_subformat[0])?$format_subformat[0]:'';

								JPluginHelper::importPlugin($plg_type);
								
								$launchButtonArray = Factory::getApplication()->triggerEvent('get' . $plg_name . 'LaunchButtonHtml', array($m_lesson));

								if (!$plg_name)
								{
									$hovertitle	=	" rel='popover' data-original-content='" . htmlentities(JText::_('COM_TJLMS_PLUGIN_DISABLED'), ENT_QUOTES) . " ' ";
									$onclick="";
									$active_btn_class = 'btn-small btn-disabled bg-lightgrey pull-right';
									// When the launch btn is disabled
									//$lock_img = JUri::root(true) . '/media/com_tjlms/images/default/icons/lock.png';
									//$lock_icon="<img src='$lock_img' class='d-inline' alt='lock icon'/></i>";

								}
								elseif (!empty($launchButtonArray) && !empty($launchButtonArray[0]))
								{
									$launchButton = $launchButtonArray[0];
								}
								else
								{
									// when it is enabled
									//$lock_icon="<i class='fa fa-unlock' aria-hidden='true'></i>";

									// When the launch btn is enabled
									//$lock_img = JUri::root(true) . '/media/com_tjlms/images/default/icons/unlock.png';
									//$lock_icon1="<img src='$lock_img' class='d-inline' alt='unlock icon'/></i>";
								}
							}
						}
						else
						{
							$hovertitle	=	" rel='popover' data-original-content='" . htmlentities($usercanAccess['msg'],ENT_QUOTES) . " ' ";

							$onclick="";
							$active_btn_class = 'btn-small btn-disabled bg-lightgrey pull-right';
							//$lock_icon="<i class='fa fa-lock mr-5' aria-hidden='true'></i>";

							// When the launch btn is enabled
							//$lock_img = JUri::root(true) . '/media/com_tjlms/images/default/icons/lock.png';
							//$lock_icon1="<img src='$lock_img' class='d-inline' alt='lock icon'/></i>";
						}

						?>

				<?php endif; ?>

			<?php
			if (!empty($m_lesson->userStatus['viewed']))
			{
				$lessonTitleClass = 'col-xs-12';

				$attempts_done_by_available = $m_lesson->userStatus['attemptsDone'];

				if ($m_lesson->no_of_attempts > 0)
				{
					$attempts_done_by_available .= " / " . $m_lesson->no_of_attempts;
				}
				else
				{
					$attempts_done_by_available .= " / " . JText::_("COM_TJLMS_LABEL_UNLIMITED_ATTEMPTS");
					$m_lesson->no_of_attempts = JText::_('COM_TJLMS_LABEL_UNLIMITED_ATTEMPTS');
				}

				if ($m_lesson->userStatus['attemptsDone'] > 0)
				{
					$reportLink = $this->tjlmshelperObj->tjlmsRoute($report_link . '&lesson_id=' . $m_lesson->id, false);

					$attemptool = JText::sprintf("COM_TJLMS_ATTEMPTS_DONE_TOOLTIP", $m_lesson->userStatus['completedAttempts'], $m_lesson->no_of_attempts);

					$popover_con = "<div>Completed attempts:" . $m_lesson->userStatus['completedAttempts']
					. "</div><div>Total attempt:" . $m_lesson->userStatus['attemptsDone'] . "</div>";

					$statusattpt = "<a class='tjmodal attempt_report' href='" . $reportLink . "' bpl='popover' data-placement='right'
					data-original-content='" . htmlentities($popover_con, ENT_QUOTES) . "'>" . $attempts_done_by_available . " </a>";

					$statusattpt = $detailed_attempts_report_link;
				}
				else
				{
					$statusattpt = $attempts_done_by_available;
				}

				$completionClass = 'label-default';

				if ($m_lesson->userStatus['status'] == 'completed' || $m_lesson->userStatus['status'] == 'passed')
				{
					$completionClass = 'label-success';
				}
				elseif ($m_lesson->userStatus['status'] == 'incomplete')
				{
					$completionClass = 'label-warning';
				}
				elseif ($m_lesson->userStatus['status'] == 'failed')
				{
					$completionClass = 'label-danger';
				}
			}
			?>
					<div id="<?php echo $m_lesson->alias; ?>" class="lessons-module_inner pb-10 pt-10">
						<div class="row">
							<div class="col-xs-12 col-sm-2 hidden-xs">
								<div class="lesson-img">
									<img class="br-10" src="<?php echo $m_lesson->image;?>"/>
								</div>
							</div>

							<div class="col-xs-12 col-sm-10">
								<div class="row">

								<?php
									if ($launchButton && isset($launchButton['html']))
									{
										echo $launchButton['html'];

										if ($launchButton['supress_lms_launch'] == 0)
										{
											$tjlms_launch = 1;
										}
									}
									else
									{
										$tjlms_launch = 1;
									}
								 ?>

									<div class="tjlms_toc__lesson-title <?php echo $lessonTitleClass; ?>">
		<!--
										<img class="d-inline" alt="<?php echo $m_lesson->format; ?>" title="<?php echo ucfirst($hovertext); ?>" src="<?php echo JUri::root(true).'/media/com_tjlms/images/default/icons/'.$m_lesson->format.'.png';?>"/>
		-->
										<span>
											<span class="d-inline fs-14 font-600"><?php echo ucfirst($m_lesson->title);?></span>
		<!--
											<span class="d-inline pl-10"><?php echo $lock_icon1; ?></span>
		-->
										</span>

										<!-- <span class="label <?php echo $completionClass;?> ml-10">
											<?php echo JText::_("COM_TJLMS_LESSON_STATUS_" . strtoupper($m_lesson->status)); ?>
										</span> -->

									</div>

							<?php if ($tjlms_launch == 1 && empty($m_lesson->userStatus['viewed'])): ?>
									<div class="col-xs-3">
										<button <?php echo $hovertitle; ?> class="br-0 btn <?php echo $active_btn_class; ?>" onclick="<?php echo $onclick?>"><?php echo $lock_icon; ?>
<!--
											<span class="lesson_attempt_action hidden-xs hidden-sm">
											<?php //echo JText::_("COM_TJLMS_LAUNCH"); ?>
											</span>
-->
											<i class="fa fa-2x fa-angle-right"></i>
<!--
											<span class="glyphicon glyphicon-play hidden-md hidden-lg"></span>
-->
										</button>

									</div>

							<?php endif; ?>
								<!--tjlms_toc__lesson-title-->
								</div>

							<?php //if( $this->checkifuserenroled == '' ||  $this->checkifuserenroled == 0): ?>

								<div class="row">
									<div class="col-md-10 col-xs-9 long_desc">
										<?php
											echo nl2br(htmlentities($m_lesson->description));
										?>
									</div>
									<?php if (!empty($m_lesson->userStatus['viewed'])): ?>

									<?php if ($tjlms_launch == 1): ?>
									<div class="col-md-2 col-xs-3">

										<button <?php echo $hovertitle; ?> class="br-0 btn <?php echo $active_btn_class; ?>" onclick="<?php echo $onclick?>"><?php echo $lock_icon; ?>
<!--
											<span class="lesson_attempt_action hidden-sm hidden-xs">
												<?php// echo JText::_("COM_TJLMS_LAUNCH"); ?>
											</span>
-->
<!--
											<span class="glyphicon glyphicon-play glyphicon glyphicon-play hidden-md hidden-lg"></span>
-->
											<i class="fa fa-2x fa-angle-right"></i>
										</button>
									</div>
									<?php endif;?>

									<?php endif; ?>
								</div>
								<!--media-content-->

							<?php //endif; ?>

							</div>
						</div>
					</div>
			<?php } ?>

		<?php
		if ($this->modules_present > 1 && !empty($module_data->lessons))
		{
			?>
				</div>
			</div>
		</div>
		<?php
		}
	}
	?>

	</div>

</div>

<script>
jQuery(document).ready(function() {
	/*var moduleId = <?php echo $this->openModuleId; ?>;*/
	var width = jQuery(window).width();
	var height = jQuery(window).height();
	jQuery('a.attempt_report').attr('rel','{handler: "iframe", size: {x: '+(width-(width*0.10))+', y: '+(height-(height*0.10))+'}}');

	/*if (moduleId){
		toggleModuleAccordion(moduleId);
	}*/
});
</script>
<script>
	jQuery(window).on('load',function () {

	jQuery('[rel="popover"]').on('hover', function (e) {
		jQuery('[rel="popover"]').not(this).popover('hide');
	});

	jQuery('[rel="popover"]').popover({
		html: true,
		trigger: 'hover',
		//container: this,
		placement: 'left',
		content: function () {
			return '<button type="button" id="close" class="close" onclick="popup_close(this);">&times;</button><div class="tjlms-toc-popover"><div class="tjlms-toc-content font-500">'+jQuery(this).attr('data-original-content')+'</div></div>';
		}
	});
});

function popup_close(btn)
{
	var div = jQuery(btn).closest('.popover').hide();
}
</script>
