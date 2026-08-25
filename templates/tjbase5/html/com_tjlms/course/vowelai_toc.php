<?php
/**
 * @package     Shika
 * @subpackage  com_tjlms
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 *
 * This is an exact copy of extended_toc.php (same markup, same classes, same whitespace) so
 * the existing site-wide CSS styles it identically. Only two additions on top: the wrapper
 * keeps the "extended-toc" class (that's what carries the .extended-toc .lesson-plan bordered
 * box from _custom.scss) plus "vowelai-toc" for any future hooks, and a module is only wrapped
 * in the numbered/collapsible accordion when it has more than one lesson — modules with a
 * single lesson (an orphan lesson auto-wrapped as its own module) render that lesson flat, with
 * no module header. A chevron icon was added to the module header (rotates via CSS).
 */

// No direct access.
defined('_JEXEC') or die;

/*layout for Image & text ads only (ie. title & img & decrip)
this will be the default layout for the module/zone
*/
jimport('joomla.html.html');
jimport('joomla.utilities.string');

use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Plugin\PluginHelper;
?>

<div class="tjlms-course-toc extended-toc vowelai-toc pt-10">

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
$module_count = 0;
$modules_data = $this->item->toc; ?>

<div class="panel-group lesson-plan mt-25" id="accordion">

<?php foreach ($modules_data as $module_data)
{
	if ($this->modules_present > 1 && !empty($module_data->lessons) && count($module_data->lessons) > 1)
	{
	?>
	<?php $module_count++; ?>
	<div class="panel panel-default relative" id="modlist_<?php	echo $module_data->id;?>">
		<div class="cursor-pointer collapsed border-0 panel-heading" data-jstoggle="collapse"
		data-target="#collapse_<?php echo $module_data->id;?>" aria-expanded="false">
			<h4 class="panel-title accordion-toggle pb-0 d-flex">
				<span><?php
					echo sprintf("%02d", $module_count); ?>
				</span>
				<span><?php echo $module_data->name; ?></span>
				<?php
					if ($module_data->completedLessonsCount == count($module_data->lessons))
					{
						?>
							<div class="hidden-xs">
								<i class="fa fa-check-circle-o"></i>
								<span class="hasTooltip ml-5 fs-13" title="<?php echo HTMLHelper::_('date', $module_data->moduleLastaccessedon, Text::_('DATE_FORMAT_LC6')); ?>">
									<?php echo HTMLHelper::_('date.relative', $module_data->moduleLastaccessedon); ?>
								</span>
							</div>
						<?php
					}
				?>
				<i class="fa fa-chevron-right vowelai-lesson-module__chev" aria-hidden="true"></i>
			</h4>
		</div>
		<div id="collapse_<?php	echo $module_data->id;?>" class="panel-collapse collapse">
			<div class="panel-body lessons-module">
	<?php
	}

	$report_link = 'index.php?option=com_tjlms&view=reports&layout=attempts&tmpl=component&course_id=' . $this->item->id;

	foreach ($module_data->lessons as $m_index => $m_lesson)
	{
		$icon = JUri::root(true) . '/media/com_tjlms/images/default/icons/';
		$multiscorm       =	0;
		$hovertext = $m_lesson->format;
		$hovertitle       = " title='" . Text::_('COM_TJLMS_LAUNCH_LESSON_TOOLTIP') . "'";
		$lessonTitleClass = 'col-xs-9';

		// Check id uploaded scorm is multi scorm
		if (isset($m_lesson->scorm_toc_tree) && !empty($m_lesson->scorm_toc_tree))
		{
			$multiscorm = 1;
		}

		if ($multiscorm != 1)
		{
			/*LANUCH button
			 * hovertitle  = POpover content
			 * disabled = if user has no access disable this
			 * active_btn_class = styling
			 * onclick =  Javscript
			 * lock_icon = for prerequisites
			 * */
			$disabled = $lockIcon = $launchButton = '';
			$activeBtnClass = 'btn-primary tjlms-btn-flat';

			$lessonUrl = "index.php?option=com_tjlms&view=lesson&lesson_id=" . $m_lesson->id . "&tmpl=component&cid=" . $this->course_id;
			$lessonUrl = $this->tjlmshelperObj->tjlmsRoute($lessonUrl, false);

			$lessonType = $m_lesson->free_lesson ? $m_lesson->free_lesson : 0;
			$courseId   = $this->canAutoEnroll ? $this->course_id : 0;
			$onclick    = "open_lessonforattempt('" . addslashes(htmlspecialchars($lessonUrl)) . "','"
			. $this->launch_lesson_full_screen . "' , '" . $courseId . "', '" . $lessonType . "');";

			$usercanAccess = $this->lessonModel->canUserLaunchFromCourse($this->item, $m_lesson, $this->oluser_id);

			if ($usercanAccess['access'] == 1)
			{
				$hovertitle     = '';
				$activeBtnClass = 'btn-default tabs-btn ripple';
				$btnTitle = Text::_("COM_TJLMS_LAUNCH");
				$disabled_div = '';

				if ($m_lesson->format != "tmtQuiz")
				{
					$plg_type         = 'tj' . $m_lesson->format;
					$format_subformat = !empty($m_lesson->sub_format) ? explode('.', $m_lesson->sub_format) : '';
					$plg_name         = isset($format_subformat[0])?$format_subformat[0]:'';

					PluginHelper::importPlugin($plg_type);
					$launchButtonArray = Factory::getApplication()->triggerEvent('get' . $plg_name . 'LaunchButtonHtml', array($m_lesson));

					if (!$plg_name)
					{
						$hovertitle     = " rel='popover' data-original-content='" . htmlentities(Text::_('COM_TJLMS_PLUGIN_DISABLED'), ENT_QUOTES) . " ' ";
						$disabled_div = 'disabled_div';
						$onclick        = "";
						$activeBtnClass = 'btn-disabled';
						$btnTitle = Text::_("COM_TJLMS_LAUNCH");

						// When the launch btn is disabled
						$lock_img = Uri::root(true) . '/media/com_tjlms/images/default/icons/lock.png';
						$lockIcon = "<img src='$lock_img' class='d-inline' alt='lock icon'/></i>";
					}
					elseif (!empty($launchButtonArray) && !empty($launchButtonArray[0]))
					{
						$launchButton = $launchButtonArray[0];
					}
					else
					{
						// When it is enabled
						//$lockIcon = "<i class='fa fa-unlock' aria-hidden='true'></i>";

						// When the launch btn is enabled
						$lock_img  = Uri::root(true) . '/media/com_tjlms/images/default/icons/unlock.png';
						$lockIcon1 = "<img src='$lock_img' class='d-inline' alt='unlock icon'/></i>";
					}
				}
			}
			else
			{
				$hovertitle     = " rel='popover' data-original-content='" . htmlentities($usercanAccess['msg'], ENT_QUOTES) . " ' ";
				$disabled_div   = 'disabled_div';
				$onclick        = "";
				$activeBtnClass = 'tabs-btn btn-disabled';
				$btnTitle       = Text::_("COM_TJLMS_LAUNCH");
				//$lockIcon       = "<i class='fa fa-lock mr-5' aria-hidden='true'></i>";

				// When the launch btn is enabled
				$lock_img  = Uri::root(true) . '/media/com_tjlms/images/default/icons/lock.png';
				$lockIcon1 = "<img src='$lock_img' class='d-inline' alt='unlock icon'/></i>";
			}
		}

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
				$attempts_done_by_available .= " / " . Text::_("COM_TJLMS_LABEL_UNLIMITED_ATTEMPTS");
				$m_lesson->no_of_attempts = Text::_('COM_TJLMS_LABEL_UNLIMITED_ATTEMPTS');
			}

			if ($m_lesson->userStatus['attemptsDone'] > 0)
			{
				$reportLink = $this->tjlmshelperObj->tjlmsRoute($report_link . '&lesson_id=' . $m_lesson->id, false);

				$popover_con = "<div>Completed attempts:" . $m_lesson->userStatus['completedAttempts']
				. "</div><div>Total attempt:" . $m_lesson->userStatus['attemptsDone'] . "</div>";

				$statusattpt = "<a class='tjmodal attempt_report' href='" . $reportLink . "' bpl='popover' data-placement='right'
				data-original-content='" . htmlentities($popover_con, ENT_QUOTES) . "'>" . $attempts_done_by_available . " </a>";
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

	<div id="<?php echo $m_lesson->alias; ?>" class="<?php echo $disabled_div; ?> lessons-module_inner pb-0 pt-10 borderb-none">
		<div class="row-fluid">
			<div class="event-lesson lesson-type hidden-xs">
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
			</div>
		</div>

		<div class="lesson-list-box mb-10 d-flex">
		<!-- <div class="lesson-type hidden-xs">
			<img class="d-inline" alt="<?php echo $m_lesson->format; ?>" title="<?php echo ucfirst($m_lesson->format); ?>"
			src="<?php echo JUri::root(true) . '/templates/tjbase5/assets/custom/images/assets/icons/' . $m_lesson->format . '.svg';?>" width="18"/>
		</div> -->

		<div class="lesson-img">
		<img class="d-inline" alt="<?php echo $m_lesson->format; ?>" title="<?php echo ucfirst($m_lesson->format); ?>"
		src="<?php echo JUri::root(true) . '/templates/tjbase5/assets/custom/images/assets/icons/' . $m_lesson->format . '.svg';?>" width="18"/>
			<!-- <img class="br-10" src="<?php echo $m_lesson->image;?>"/> -->
		</div>

		<div class="tabs-lesson m-10">
			<div class="tabs-lesson_inner tjlms_toc__lesson-title">
				<h5 class="">

				<span class="mr-10"><?php echo ucfirst($m_lesson->title);?></span>

				<!-- <?php if (!empty($m_lesson->userStatus['viewed']))
					{
					?>
					<span class="label <?php echo $m_lesson->userStatus['status'] == 'not_started' ? 'label-default' : $completionClass; ?>">
						<?php echo Text::_("COM_TJLMS_LESSON_STATUS_" . strtoupper($m_lesson->userStatus['status'])); ?>
					</span>
					<?php
					}
				?> -->
				</h5>
				<!-- Showing associatefie of lessons. -->
				<?php
				$lessonModel = JModelLegacy::getInstance('lesson', 'TjlmsModel');
				$lesson_typedata = $lessonModel->getlesson_typedata($m_lesson->id, $m_lesson->format);
				?>

				<span class="d-inline fs-13 px-10 text-center hidden-xs hidden-sm">
				<?php
				if ($lesson_typedata->associateFiles)
				{
				?>
					<img src="<?php echo JUri::root();?>templates/tjbase5/assets/custom/images/assets/thin-attachments.svg" class="px-5 lesson_associate">
					<?php echo ucfirst(count($lesson_typedata->associateFiles));?>
				<?php
				}
				?>
				</span>

				<span class="border-r fs-13 hidden-xs hidden-sm mr-10">
				<!-- Time Spent code starts -->
				<?php if (!empty($m_lesson->userStatus['viewed']))
				{
				?>
					<img src="<?php echo JUri::root();?>templates/tjbase5/assets/custom/images/assets/time.svg" class="px-5" class="px-5 lesson_spenttime">
					<?php //echo Text::_("COM_TJLMS_USER_TOTAL_TIME_ON_LESSON");?>
					<?php echo $m_lesson->userStatus['totalTimeSpent']; ?>
				<?php
				}
				?>
				</span>
				<?php if (!empty($m_lesson->userStatus['viewed']))
					{
					?>
					<span class="label <?php echo $m_lesson->userStatus['status'] == 'not_started' ? 'label-default' : $completionClass; ?>">
						<?php echo Text::_("COM_TJLMS_LESSON_STATUS_" . strtoupper($m_lesson->userStatus['status'])); ?>
					</span>
					<?php
					}
				?>

				<!-- Time Spent code starts -->
			</div>

			<div class="tabs-longdesc mb-5">
				<?php
				if ($m_lesson->description)
				{
				?>
					<div class="long_desc">

						<?php
							if (strlen($m_lesson->description) > 175 )
							{
								echo nl2br(HTMLHelper::_('string.truncate', $this->escape($m_lesson->description), 75, false)) . '<a href="javascript:" class="r-more">More</a>';
							}
							else
							{
								echo nl2br($this->escape($m_lesson->description));
							}
						?>
					</div>
					<div class="long_desc_extend" style="display:none;">
					<?php
						echo nl2br(htmlentities($m_lesson->description)).'<a href="javascript:" class="r-less">...Less</a>';
					?>
					</div>
				<?php
				}
				?>
			</div>

			<?php
			if ($tjlms_launch == 1 && empty($m_lesson->userStatus['viewed']))
			{
				?>
				<div>
					<a <?php echo $hovertitle; ?> class="br-0 btn <?php echo $activeBtnClass; ?>" onclick="<?php echo $onclick?>"><?php echo $lockIcon; ?>
						<span class="lesson_attempt_action hidden-xs hidden-sm">
						<?php echo Text::_("COM_TJLMS_LAUNCH"); ?>
						</span>
						<span class="glyphicon glyphicon-play hidden-md hidden-lg"></span>
					</a>
				</div>
				<?php
			}
			?>

			<?php if (!empty($m_lesson->userStatus['viewed']))
			{
				$btnTitle = Text::_("COM_TJLMS_CONTINUE");
				$tickIcon = "";

				if ($m_lesson->userStatus['status'] == 'completed' || $m_lesson->userStatus['status'] == 'passed' || $m_lesson->userStatus['status'] == 'failed')
				{
					if ($m_lesson->no_of_attempts == "Unlimited" || $m_lesson->no_of_attempts > $m_lesson->userStatus['completedAttempts'])
					{
					$btnTitle = Text::_("COM_TJLMS_START_OVER");
					$tickIcon = '<i class="valign-top fa fa-check"></i>';
					}
					else
					{
						$btnTitle = Text::_("COM_TJLMS_ATTEMPT_EXHAUSTED");
						$tickIcon = '<i class="valign-top fa fa-check"></i>';
					}
				 } ?>
				<div>
					<div class="small pb-10 pt-5">
						<div>
							<span class="border-r pr-10 mr-10 hidden-xs detail-subtext"><?php echo Text::_("COM_TJLMS_USER_STARTED_LESSON_ON");?></span>&nbsp;
								<sapn class="detail-subtext-small"><?php echo $m_lesson->userStatus['startedOn']; ?>
							</span>&nbsp | &nbsp

							<span class="hidden-xs pr-10 mr-10 detail-subtext"><?php echo Text::_("COM_TJLMS_USER_LAST_ACCESSED_LESSON_ON");?></span>&nbsp;
								<span class="detail-subtext-small"><?php echo $m_lesson->userStatus['lastAccessedOn']; ?>
							</span>&nbsp | &nbsp
						</div>
						<div>
							<span class="border-r mr-10 detail-subtext"><?php echo Text::_("COM_TJLMS_USER_TOTAL_TIME_ON_LESSON");?></span>
								&nbsp;
								<span  class="detail-subtext-small"><?php echo $m_lesson->userStatus['totalTimeSpent']; ?>
							</span>&nbsp | &nbsp
							<?php if ($m_lesson->format != 'feedback')
							{
							?>
								<span class="hidden-xs border-r pr-10 mr-10 detail-subtext"><?php echo Text::_("COM_TJLMS_TOC_HEAD_SCORE");?></span>&nbsp;
									<span class="detail-subtext-small"><?php echo $m_lesson->userStatus['score']; ?>
								</span>&nbsp | &nbsp
							<?php
							}
							?>
							<br class="visible-xs">
							<span class="border-r mr-10 detail-subtext"><?php echo Text::_("ATTEMPTS");?></span>
								&nbsp;<span class="detail-subtext-small"><?php echo $statusattpt;?>
							</span>
						</div>
					</div>

				<?php
				if ($tjlms_launch == 1)
				{
				?>
				<div>
					<a <?php echo $hovertitle; ?> class="br-0 btn <?php echo $activeBtnClass; ?>" onclick="<?php echo $onclick?>">
					<?php echo $lockIcon; ?>
						<span class="lesson_attempt_action hidden-sm hidden-xs">
							<?php echo $btnTitle; ?>
						</span>
						<span class="glyphicon glyphicon-play glyphicon glyphicon-play hidden-md hidden-lg"></span>

<!--
						<span class="lesson_tick">
							<?php echo $tickIcon; ?>
						</span>
-->
					</a>

				</div>
				<?php
				}
				?>

				</div>
			<?php
			}
			?>
		</div>

	</div>


	</div>

	<?php
	}
	if ($this->modules_present > 1 && !empty($module_data->lessons) && count($module_data->lessons) > 1)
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

<!--html for modal on click of unlimited-->
<div class="modal fade" id="tjModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">

      <div class="modal-header">
        <h5 class="modal-title">Attempt Report</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>

      <div class="modal-body p-0">
        <iframe id="tjModalFrame" width="100%" height="400" style="border:none;"></iframe>
      </div>

    </div>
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
});

jQuery(document).ready(function () {

	jQuery('[rel="popover"]').each(function () {
		var $triggerEl = jQuery(this);

		$triggerEl.popover({
			html: true,
			trigger: 'click',
			placement: 'left',
			content: function () {
				return '<button type="button" class="close" onclick="popup_close(this);">&times;</button>' +
					'<div class="tjlms-toc-popover">' +
					'<div class="tjlms-toc-content font-500">' +
						$triggerEl.attr('data-original-content') +
					'</div>' +
					'</div>';
			}
		});
	});

});

function popup_close(btn)
{
	var div = jQuery(btn).closest('.popover').hide();
}
</script>

<!-- script for modal on click of Unlimited inside lession plan -->
<script>
document.addEventListener('click', function (e) {
  const link = e.target.closest('.tjmodal');
  if (!link) return;

  e.preventDefault();
  e.stopImmediatePropagation();

  let url = link.getAttribute('href');

  if (!url.includes('tmpl=component')) {
    url += (url.includes('?') ? '&' : '?') + 'tmpl=component';
  }

  const modal = document.getElementById('tjModal');
  const iframe = document.getElementById('tjModalFrame');

  iframe.src = url;

  // show modal manually
  modal.style.display = 'block';
  modal.classList.add('show');

  // create backdrop
  let backdrop = document.createElement('div');
  backdrop.id = 'customBackdrop';
  backdrop.style.position = 'fixed';
  backdrop.style.top = 0;
  backdrop.style.left = 0;
  backdrop.style.width = '100%';
  backdrop.style.height = '100%';
  backdrop.style.background = 'rgba(0,0,0,0.6)';
  backdrop.style.zIndex = '1050';

  document.body.appendChild(backdrop);

  // move modal to body
  document.body.appendChild(modal);

}, true);


// close button
document.addEventListener('click', function (e) {
  if (e.target.closest('.btn-close')) {

    const modal = document.getElementById('tjModal');

    modal.style.display = 'none';
    modal.classList.remove('show');

    document.getElementById('tjModalFrame').src = '';

    const backdrop = document.getElementById('customBackdrop');
    if (backdrop) backdrop.remove();
  }
});
</script>
