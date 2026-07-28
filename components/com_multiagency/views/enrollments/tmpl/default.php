<?php
/**
 * @package     Multiagency
 * @subpackage  multiagency
 *
 * @copyright   Copyright (C) 2009 - 2019 Techjoomla. All rights reserved.
 * @license     http:/www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */

// No direct access
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Form\FormHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

HTMLHelper::_('behavior.multiselect');
HTMLHelper::_('bootstrap.tooltip');

/** @var $this MultiagencyViewEnrollments */
$listOrder = $this->state->get('list.ordering');
$listDirn  = $this->state->get('list.direction');

//~ HTMLHelper::script( JUri::root().'media/com_multiagency/js/index.js' );
?>

<div id="multiagency-enroll" class="multiagency-wrapper tjBs3">
<form  method="post" name="adminForm" id="adminForm" class="form-horizontal">
	<div class="modal-content multiagency-filters">
		<div class="modal-header ">
			<button type="button" class="close" onclick="window.multiAgency.UI.Enrollment.closeEnrollmentPopups(); return false;">&times;</button>
				<h3 class="modal-title tjmodal-enroll-title center pt-10 pb-10 pr-0 pl-0">
					<?php echo Text::sprintf('COM_MULTIAGENCY_FORM_TITLE_ENROLL_CONTENT', $this->courseInfo->title);?>
				</h3>
		</div>
		<div class="modal-body enroll-users" id="enrollusers">
			<div class="techjoomla-bootstrap multiagency_enrolUsers">
					<?php echo $this->loadTemplate('users'); ?>
				<?php
				FormHelper::addFieldPath(JPATH_ADMINISTRATOR . '/components/com_tjlms/models/fields/');
				$Courses = FormHelper::loadFieldType('courses', false);
				$this->courseoptions=$Courses->getOptionsExternally();
				echo HTMLHelper::_('select.genericlist', $this->courseoptions, 'selectedcourse[]', 'class="btn input-medium hidden" multiple="multiple" size="10" name="groupfilter"', "value", "text", $this->course_id);
				echo HTMLHelper::_('form.token'); ?>
			</div>
		</div>
		<div class="modal-footer">
			<div class="enroll-footer multiagency-enroll-users">
				<a role="button" class="btn" aria-hidden="true" onclick="multiAgency.UI.Enrollment.closeEnrollmentPopups(); return false;">
					<?php echo Text::_('JLIB_HTML_BEHAVIOR_CLOSE');?>
				</a>
				<a class="btn btn-primary enroll-btn multiagencyEnroll" name="enroll" value=""><?php echo Text::_('MULTIAGENCY_COURSE_ENROL'); ?></a>
			</div>
		</div>
	</div>

	<input id="notify_user_enroll" type="hidden" name="notify_user" value="1" checked='checked'>
	<input type="hidden" name="task" id="task" value="enrollments.enrolluser" />
	<input type="hidden" name="boxchecked" value="0"/>
	<input type="hidden" name="type" id="type" value="<?php echo $this->type; ?>"/>
	<input type="hidden" name="controller" value="enrollments"/>
	<input type="hidden" name="option" value="com_multiagency" />
	<input type="hidden" name="filter_order" value="<?php echo $listOrder; ?>" />
	<input type="hidden" name="filter_order_Dir" value="<?php echo $listDirn; ?>" />
	<input type="hidden" name="plan_id" id="plan_id" value="<?php echo $this->app->input->getInt('plan_id'); ?>"/>
	<input type="hidden" name="licence_id" id="licence_id" value="<?php echo $this->app->input->getInt('licence_id'); ?>"/>
	<input type="hidden" name="sender_msg" id="sender_msg" value="" />
</form>
</div>

<div class="modal fade" id="enrolmentProgress" role="dialog">
	<div class="modal-dialog modal-dialog-centered" role="document">
		<div class="modal-content">
			<!-- Modal Header -->
			<div class="modal-header">
				<h4 class="modal-title font-600"><?php echo Text::_("COM_TJLMS_ENROLMENT_MODAL_HEADER");?></h4>
			</div>
			<!-- Modal body -->
			<div class="modal-body">
				<div class="modal-body-inner">
					<div class="progress pb-0 h-20">
						<div class="progress-bar progress-bar-striped active" role="progressbar"
							aria-valuenow="40" aria-valuemin="0" aria-valuemax="100" style="width:0%">
							<?php echo Text::sprintf("COM_TJLMS_ENROLMENT_COPY_PROGRESS", '0%');?>
						</div>
					</div>
					<div class="failed-enrolments hide">
						<h5 class="font-600"><?php echo Text::_("COM_TJLMS_ENROLMENT_FAILED_ENROLMENTS");?></h5>
						<ul class="failed-enrolments-content list-unstyled">
						</ul>
					</div>
				</div>
<!-- 				<div class="completed-info hide">
					<p class="alert alert-success"><?php //echo Text::_("COM_TJLMS_ENROLMENT_COPY_MODAL_REDIRECTION"); ?></p> -->
<!-- 				</div> -->
			</div>
			<!-- Modal footer -->
			<div class="modal-footer hide">
				<button type="button" class="btn btn-default close-modal" onclick="location.reload(); return false"data-dismiss="modal"><?php echo Text::_("COM_TJLMS_ENROLMENT_MODAL_CLOSE");?></button>
			</div>
		</div>
	</div>
</div>
