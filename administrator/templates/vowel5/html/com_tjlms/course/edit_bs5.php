<?php
/**
 * @package     Shika
 * @subpackage  com_tjlms
 *
 * @author      Techjoomla extensions@techjoomla.com
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
// No direct access
defined('_JEXEC') or die;
use Joomla\CMS\Language\Text;

use Joomla\CMS\Router\Route;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Layout\LayoutHelper;

HTMLHelper::addIncludePath(JPATH_COMPONENT . '/helpers/html');

jimport('joomla.filesystem.file');

HTMLHelper::_('behavior.keepalive');

if (JVERSION >= '3.0')
{
	HTMLHelper::_('bootstrap.tooltip');
	HTMLHelper::_('behavior.formvalidator');
	HTMLHelper::_('behavior.multiselect');
}
else
{
	HTMLHelper::_('behavior.tooltip');
	HTMLHelper::_('behavior.formvalidation');
	HTMLHelper::_('formbehavior.chosen', '#jform_catid', null, array('disable_search_threshold' => 0 ));
}

include_once JPATH_COMPONENT . '/js_defines.php';

$allow_paid_courses = $this->tjlmsparams->get('allow_paid_courses', '0', 'INT');
$enable_ai          = $this->tjlmsparams->get('enable_ai', '0', 'INT');

// Import helper for declaring language constant
JLoader::import('TjlmsHelper', JPATH_ROOT . '/administrator/components/com_tjlms/helpers/tjlms.php');

// Call helper function
TjlmsHelper::getLanguageConstant();

?>

<script type="text/javascript">

	jQuery(window).on('load', function() {

		var certReq= jQuery("#jform_certificate_term").val();
		if(certReq==1 || certReq==2){
				jQuery('#jform_certificate_id-lbl').append('<span id="add_star" class="star">&nbsp;*</span>');
				jQuery('#jform_certificate_id').addClass('required');
		}

		jQuery(document.body).on('change',"#jform_certificate_term",function (e) {
			jQuery('#add_star').remove();
			var certReq= jQuery("#jform_certificate_term option:selected").val();
			if(certReq==1 || certReq==2){
				jQuery('#jform_certificate_id-lbl').append('<span id="add_star" class="star">&nbsp;*</span>');
				jQuery('#jform_certificate_id').addClass('required');
			}else{
				jQuery('#add_star').remove();
				jQuery('#jform_certificate_id').removeClass('required');
			}
		});

		var current_entered_char = jQuery("#jform_short_desc").val().length;
		var characters = lesson_characters_allowed;

		var sht_desc_length_onload = characters - current_entered_char;

		jQuery( '#max_body1' ).html(sht_desc_length_onload);

		jQuery("#jform_title").blur(function(){
				jQuery(this).val(jQuery.trim(jQuery(this).val()));
		});

		jQuery("#jform_short_desc").blur(function(){
				jQuery(this).val(jQuery.trim(jQuery(this).val()));
		});

		jQuery(document).on('change', 'input[name="jform[type]"]:checked', '#course-form',function (e) {
				var courseType = jQuery('input[name="jform[type]"]:checked', '#course-form').val();
				if (courseType == 1)
				{
					jQuery('.planName').addClass('required');
					jQuery('.subs_plan_price').addClass('required');
				}
				else
				{
					jQuery('.planName').removeClass('required');
					jQuery('.subs_plan_price').removeClass('required');
				}
			});

	});

	Joomla.submitbutton = function(task)
	{
		if (task == 'course.cancel') {
			Joomla.submitform(task, document.getElementById('course-form'));
		}
		else
		{
			var courseTitle = jQuery.trim(jQuery('#jform_title').val());
			var rex         = /(<([^>]+)>)/ig;
			var courseName  = courseTitle.replace(rex , "");
			jQuery('#jform_title').val(courseName);

			var courseType  = jQuery('input[name="jform[type]"]:checked', '#course-form').val();
			var duration    = jQuery('.subs_plan_duration').val();
			var timeMeasure = jQuery('.timeMeasure').val();

			if (courseType == 1 && duration == 0 && timeMeasure != "unlimited")
			{
				enqueueSystemMessage("<?php	echo Text::_('COM_TJLMS_SUBSCRIPTION_PLAN_INVALID_DURATION');	?>",".admin.com_tjlms.view-course");

				return false;
			}

			if (courseType==1)
			{
				jQuery('.planName').addClass('required');
				jQuery('.subs_plan_price').addClass('required');
			}

			if (document.formvalidator.isValid(document.getElementById('course-form')))
			{
				//var ispaid = jQuery('.lms_course_type').val();

				var ispaid = jQuery('input[name="jform[type]"]:checked', '#course-form').val();

				//check date
				<?php if (empty($this->item->id)) : ?>

					var selectedDate = jQuery('#jform_start_date').val();
					courseStartDate = new Date(selectedDate);
					courseStartDate.setHours(0, 0, 0, 0);

				<?php endif; ?>

				if (ispaid == 1)
				{
					// If course is guest then it can be paid course
					var accessLevel = jQuery('#jform_access').val();

					if (accessLevel == 5)
					{
						enqueueSystemMessage("<?php	echo Text::_('COM_TJLMS_GUESTCOURSE_PAID_VALIDATION');	?>",".admin.com_tjlms.view-course");
						return false;
					}

					/* can select any number of subs plans aslo when any number of clone are made. */
					var flag = 0;
				}
				<?php //echo $this->form->getField('description')->save() ?>;
				jQuery(".btn-small").attr('disabled', true);

				Joomla.submitform(task, document.getElementById('course-form'));
			}
		}
	}

	jQuery(document).keypress(function (e) {
		if(e.which == 13 && e.target.nodeName != "TEXTAREA") return false;
	});
</script>

<div class="<?php echo COM_TJLMS_WRAPPER_DIV ?>">
	<form action="<?php echo Route::_('index.php?option=com_tjlms&view=course&layout=edit&id=' . (int) $this->item->id); ?>" method="post" enctype="multipart/form-data" name="adminForm" id="course-form" class="form-validate">
		<input type="hidden" name="task" value="" />
		<?php echo HTMLHelper::_('form.token'); ?>
		<div class="form-horizontal">
			<div class="row">
				<div class="col-sm-12">
				<!-- Add tabs in case of only paid,extra or permission data  -->
				<?php echo HTMLHelper::_('uitab.startTabSet', 'myTab', array('active' => 'general')); ?>
				<?php if ($this->form_extra || $allow_paid_courses == 1 || $enable_ai == 1 || $this->canDo->get('core.create')) : ?>
					<?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'general', Text::_('COM_TJLMS_TITLE_COURSE', true)); ?>
				<?php endif; ?>
				<!-- End add tabs in case of only paid,extra or permission data  -->

				<!-- General tabs starts here  -->
            <div class="col-sm-6">
				<div class="control-group" style="display:none">
					<div class="control-label"><?php echo $this->form->getLabel('id'); ?></div>
					<div class="controls"><?php echo $this->form->getInput('id'); ?></div>
				</div>

				<?php echo $this->form->renderField('created_by'); ?>

				<?php echo $this->form->renderField('title'); ?>

				<?php echo $this->form->renderField('alias'); ?>

				<?php echo $this->form->renderField('catid'); ?>

				<div class="control-group">
					<div class="control-label"><?php echo $this->form->getLabel('short_desc'); ?></div>
					<div class="controls">
						<?php echo $this->form->getInput('short_desc'); ?>
						<div class="sa_charlimit help-inline">
							<span id ="max_body1" ><?php echo $this->characters_allowed; ?></span>
							<span id="sBann1"><?php echo Text::_('COM_TJLMS_LEFT_CHAR');?></span>
						</div>
					</div>
				</div>
			</div>
			<div class="col-sm-12">
				<div class="control-group">
					<div class="control-label"><?php echo $this->form->getLabel('description'); ?></div>
					<div class="controls"><?php echo $this->form->getInput('description'); ?></div>
				</div>
			</div>
			<div class="col-sm-6">
				<div class="control-group">
					<div class="control-label"><?php echo $this->form->getLabel('image'); ?></div>
					<div class="controls ">
						<?php echo $this->form->getInput('image'); ?>
						<span class="help-block">
							<?php echo Text::_('COM_TJLMS_SUPPORTED_MEDIA_FILES_COURSE'); ?>
						</span>
					</div>
				</div>

				<input type="hidden" name="jform[image]" id="jform_image_hidden" value="<?php echo $this->item->image ?>" />

				<?php if (!empty($this->item->image)) : ?>
					<div class="control-group">
						<div class="controls "><img src="<?php echo $this->courseImage ?>"></div>
					</div>
				<?php endif; ?>

				<?php echo $this->form->renderField('state'); ?>

				<?php echo $this->form->renderField('featured'); ?>

				<?php echo $this->form->renderField('admin_approval'); ?>
			
				<?php echo $this->form->renderField('auto_enroll'); ?>

				<?php echo $this->form->renderField('start_date'); ?>

				<?php echo $this->form->renderField('access'); ?>

				<?php echo $this->form->renderField('certificate_term'); ?>

				<?php echo $this->form->renderField('certificate_id'); ?>

				<?php echo $this->form->renderField('expiry'); ?>

				<?php if ($this->tjlmsparams->get('social_integration', '', 'STRING') == 'easysocial'): ?>
					<div class="control-group">
						<div class="control-label"><?php echo $this->form->getLabel('esbadges'); ?>
						</div>
						<div class="controls"><?php echo $this->form->getInput('esbadges'); ?>
						</div>
					</div>
				<?php endif; ?>

					<?php if ($this->enable_tags == 1): ?>
						<div class="control-group">
							<div class="control-label"><?php echo $this->form->getLabel('tags'); ?>
							</div>
							<div class="controls"><?php echo $this->form->getInput('tags'); ?>
							</div>
						</div>
					<?php endif; ?>
				<?php echo $this->form->getInput('group_id'); ?>
				</div>
			<!--GENERAL TAB ENDS-->

				<?php if ($this->form_extra || $allow_paid_courses == 1 || $this->canDo->get('core.create')) : ?>
					<?php echo HTMLHelper::_('uitab.endTab'); ?>
				<?php endif; ?>
				
				<!-- Details tabs ends here  -->

				<!--PRICING TAB START-->
				
				    <?php if ($allow_paid_courses == 1): ?>
						<?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'pricing', Text::_('COM_TJLMS_TITLE_TAB_PRICING', true)); ?>
							<!-- <fieldset class="adminform"> -->
							<?php echo $this->form->renderField('type'); ?>

							<?php echo $this->form->renderField('subsplans'); ?>
							<!-- </fieldset> -->
							<?php echo HTMLHelper::_('uitab.endTab'); ?>
				
						<!--PRICING TAB ENDS-->

				<?php endif; ?>

				<!--KNOWLEDGE ARTEFACT TAB START-->

				<?php if ($enable_ai == 1) : ?>
					<?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'knowledgeartefact', Text::_('COM_TJLMS_TAB_KNOWLEDGE_ARTEFACT', true)); ?>

					<?php if (empty($this->item->id)) : ?>
						<div class="alert alert-info">
							<?php echo Text::_('COM_TJLMS_SAVE_KA_DETAILS_MSG'); ?>
						</div>
					<?php else : ?>
						<?php
						JLoader::register('TjlmsModelAiknowledgeartefact', JPATH_ADMINISTRATOR . '/components/com_tjlms/models/aiknowledgeartefact.php');
						$kaModel   = new TjlmsModelAiknowledgeartefact;
						$kaItems   = $kaModel->getItemsForCourse($this->item->id);
						$kaLessons = $kaModel->getCourseLessons($this->item->id);
						?>

						<style type="text/css">
							.ka-panel { padding: 6px 2px 4px; }
							.ka-card {
								background: #fff;
								border: 1px solid #e3e6ec;
								border-radius: 10px;
								padding: 22px 24px 20px;
								margin-bottom: 22px;
								box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
							}
							.ka-card-title {
								font-size: 15px;
								font-weight: 600;
								color: #1f2430;
								margin: 0 0 18px;
							}
							.ka-panel .form-label {
								font-weight: 500;
								font-size: 13px;
								color: #4b5566;
								margin-bottom: 6px;
							}
							.ka-panel .form-control,
							.ka-panel .form-select {
								border-radius: 6px;
							}
							.ka-form-status {
								display: inline-block;
								font-size: 13px;
								font-weight: 500;
								margin-top: 14px;
							}
							.modal-footer .ka-form-status { margin-top: 0; }
							.ka-list-heading {
								font-size: 15px;
								font-weight: 600;
								color: #1f2430;
								margin: 0 0 12px;
							}
							.ka-table-wrap {
								background: #fff;
								border: 1px solid #e3e6ec;
								border-radius: 10px;
								overflow: hidden;
							}
							.ka-table-wrap table { margin-bottom: 0; }
							.ka-table-wrap thead th {
								background: #f7f8fb;
								font-size: 11px;
								text-transform: uppercase;
								letter-spacing: .04em;
								color: #6b7280;
								border-bottom: 1px solid #e3e6ec;
								font-weight: 600;
								white-space: nowrap;
							}
							.ka-table-wrap td, .ka-table-wrap th {
								padding: 13px 18px;
								vertical-align: middle;
							}
							.ka-table-wrap tbody tr:not(:last-child) td { border-bottom: 1px solid #eef0f4; }
							.ka-status-badge {
								display: inline-block;
								padding: 3px 11px;
								border-radius: 999px;
								font-size: 12px;
								font-weight: 600;
								text-transform: capitalize;
								line-height: 1.6;
							}
							.ka-status-processed { background: #e6f6ec; color: #1e8e3e; }
							.ka-status-processing { background: #eaf1fd; color: #1a56db; }
							.ka-status-pending { background: #f1f2f4; color: #5f6368; }
							.ka-status-failed { background: #fdecec; color: #d93025; }
							.ka-no-items td { text-align: center; color: #8a92a3; padding: 26px 18px; }
							.ka-edit-textarea {
								font-family: SFMono-Regular, Consolas, 'Liberation Mono', Menlo, monospace;
								font-size: 13px;
								line-height: 1.5;
							}
						</style>

						<div class="ka-panel">
							<input type="hidden" id="ka_course_id" value="<?php echo (int) $this->item->id; ?>" />

							<div class="ka-card">
								<h3 class="ka-card-title"><?php echo Text::_('COM_TJLMS_KA_ADD_NEW'); ?></h3>

								<div class="row g-3 align-items-end">
									<div class="col-md-3">
										<label class="form-label" for="ka_source_type"><?php echo Text::_('COM_TJLMS_KA_SOURCE_TYPE'); ?></label>
										<select id="ka_source_type" class="form-select">
											<option value="pdf"><?php echo Text::_('COM_TJLMS_KA_SOURCE_PDF'); ?></option>
											<option value="doc"><?php echo Text::_('COM_TJLMS_KA_SOURCE_DOC'); ?></option>
											<option value="ppt"><?php echo Text::_('COM_TJLMS_KA_SOURCE_PPT'); ?></option>
											<option value="audio"><?php echo Text::_('COM_TJLMS_KA_SOURCE_AUDIO'); ?></option>
											<option value="video"><?php echo Text::_('COM_TJLMS_KA_SOURCE_VIDEO'); ?></option>
											<option value="youtube"><?php echo Text::_('COM_TJLMS_KA_SOURCE_YOUTUBE'); ?></option>
											<option value="existing_content"><?php echo Text::_('COM_TJLMS_KA_SOURCE_EXISTING'); ?></option>
										</select>
									</div>
									<div class="col-md-3">
										<label class="form-label" for="ka_title"><?php echo Text::_('COM_TJLMS_KA_TITLE'); ?></label>
										<input type="text" id="ka_title" class="form-control" />
									</div>
									<div class="col-md-4">
										<div class="ka-field ka-field-file">
											<label class="form-label" for="ka_source_file"><?php echo Text::_('COM_TJLMS_KA_UPLOAD_FILE'); ?></label>
											<input type="file" id="ka_source_file" class="form-control" />
										</div>

										<div class="ka-field ka-field-youtube" style="display:none;">
											<label class="form-label" for="ka_source_url"><?php echo Text::_('COM_TJLMS_KA_YOUTUBE_URL'); ?></label>
											<input type="text" id="ka_source_url" class="form-control" placeholder="https://www.youtube.com/watch?v=..." />
										</div>

										<div class="ka-field ka-field-existing" style="display:none;">
											<label class="form-label" for="ka_existing_lesson_id"><?php echo Text::_('COM_TJLMS_KA_SELECT_LESSON'); ?></label>
											<select id="ka_existing_lesson_id" class="form-select">
												<option value=""><?php echo Text::_('COM_TJLMS_JOPTION_SELECT_DEFAULT'); ?></option>
												<?php foreach ($kaLessons as $lesson) : ?>
													<option value="<?php echo (int) $lesson->id; ?>"><?php echo htmlspecialchars($lesson->title); ?></option>
												<?php endforeach; ?>
											</select>
										</div>
									</div>
									<div class="col-md-2">
										<button type="button" class="btn btn-primary w-100" id="ka_upload_btn"><?php echo Text::_('COM_TJLMS_KA_UPLOAD_PROCESS'); ?></button>
									</div>
								</div>

								<div class="row">
									<div class="col-12">
										<span id="ka_status_msg" class="ka-form-status"></span>
									</div>
								</div>
							</div>

							<h3 class="ka-list-heading"><?php echo Text::_('COM_TJLMS_KA_LIST_HEADING'); ?></h3>

							<div class="ka-table-wrap">
								<table class="table table-hover align-middle" id="ka_list_table">
									<thead>
										<tr>
											<th><?php echo Text::_('COM_TJLMS_KA_TITLE'); ?></th>
											<th><?php echo Text::_('COM_TJLMS_KA_SOURCE_TYPE'); ?></th>
											<th><?php echo Text::_('COM_TJLMS_KA_STATUS'); ?></th>
											<th><?php echo Text::_('COM_TJLMS_KA_CREATED_ON'); ?></th>
											<th></th>
										</tr>
									</thead>
									<tbody>
										<?php foreach ($kaItems as $kaItem) : ?>
											<tr data-id="<?php echo (int) $kaItem->id; ?>">
												<td><?php echo htmlspecialchars($kaItem->title); ?></td>
												<td><?php echo htmlspecialchars($kaItem->source_type); ?></td>
												<td><span class="ka-status-badge ka-status-<?php echo htmlspecialchars($kaItem->status); ?>"><?php echo htmlspecialchars($kaItem->status); ?></span></td>
												<td><?php echo htmlspecialchars($kaItem->created_on); ?></td>
												<td>
													<?php if ($kaItem->status === 'processed') : ?>
														<button type="button" class="btn btn-outline-secondary btn-sm ka-edit-btn" data-id="<?php echo (int) $kaItem->id; ?>" data-title="<?php echo htmlspecialchars($kaItem->title); ?>">
															<?php echo Text::_('COM_TJLMS_KA_EDIT'); ?>
														</button>
													<?php endif; ?>
													<button type="button" class="btn btn-outline-danger btn-sm ka-delete-btn" data-id="<?php echo (int) $kaItem->id; ?>">
														<?php echo Text::_('COM_TJLMS_KA_DELETE'); ?>
													</button>
												</td>
											</tr>
										<?php endforeach; ?>
										<?php if (empty($kaItems)) : ?>
											<tr class="ka-no-items"><td colspan="5"><?php echo Text::_('COM_TJLMS_KA_NO_ITEMS'); ?></td></tr>
										<?php endif; ?>
									</tbody>
								</table>
							</div>
						</div>

						<div class="modal fade" id="ka_edit_modal" tabindex="-1" aria-hidden="true">
							<div class="modal-dialog modal-lg modal-dialog-scrollable">
								<div class="modal-content">
									<div class="modal-header">
										<h5 class="modal-title" id="ka_edit_modal_title"><?php echo Text::_('COM_TJLMS_KA_EDIT_MATERIAL'); ?></h5>
										<button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
									</div>
									<div class="modal-body">
										<textarea id="ka_edit_content" class="form-control ka-edit-textarea" rows="22"></textarea>
									</div>
									<div class="modal-footer">
										<span id="ka_edit_status_msg" class="ka-form-status me-auto"></span>
										<button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo Text::_('JCANCEL'); ?></button>
										<button type="button" class="btn btn-primary" id="ka_edit_save_btn"><?php echo Text::_('JSAVE'); ?></button>
									</div>
								</div>
							</div>
						</div>


						<script type="text/javascript">
							var ka_file_required_msg = "<?php echo Text::_('COM_TJLMS_KA_FILE_REQUIRED'); ?>";
							var ka_processing_msg = "<?php echo Text::_('COM_TJLMS_KA_PROCESSING'); ?>";
							var ka_processing_error_msg = "<?php echo Text::_('COM_TJLMS_KA_PROCESSING_ERROR'); ?>";
							var ka_delete_confirm_msg = "<?php echo Text::_('COM_TJLMS_KA_DELETE_CONFIRM'); ?>";
							var ka_delete_label = "<?php echo Text::_('COM_TJLMS_KA_DELETE'); ?>";
							var ka_edit_label = "<?php echo Text::_('COM_TJLMS_KA_EDIT'); ?>";
							var ka_no_items_msg = "<?php echo Text::_('COM_TJLMS_KA_NO_ITEMS'); ?>";
							var ka_edit_load_error_msg = "<?php echo Text::_('COM_TJLMS_KA_MATERIAL_LOAD_FAILED'); ?>";
							var ka_edit_saving_msg = "<?php echo Text::_('COM_TJLMS_KA_MATERIAL_SAVING'); ?>";

							jQuery(document).ready(function ($) {
								function kaToggleFields()
								{
									var type = $('#ka_source_type').val();
									$('.ka-field').hide();

									if (type === 'youtube')
									{
										$('.ka-field-youtube').show();
									}
									else if (type === 'existing_content')
									{
										$('.ka-field-existing').show();
									}
									else
									{
										$('.ka-field-file').show();
									}
								}

								$('#ka_source_type').on('change', kaToggleFields);
								kaToggleFields();

								$('#ka_upload_btn').on('click', function () {
									var type = $('#ka_source_type').val();
									var courseId = $('#ka_course_id').val();
									var statusEl = $('#ka_status_msg');

									var formData = new FormData();
									formData.append('course_id', courseId);
									formData.append('source_type', type);
									formData.append('title', $('#ka_title').val());

									if (type === 'youtube')
									{
										formData.append('source_url', $('#ka_source_url').val());
									}
									else if (type === 'existing_content')
									{
										formData.append('existing_lesson_id', $('#ka_existing_lesson_id').val());
									}
									else
									{
										var fileInput = $('#ka_source_file')[0];

										if (!fileInput.files.length)
										{
											statusEl.text(ka_file_required_msg).removeClass('text-success text-info').addClass('text-danger');
											return;
										}

										formData.append('source_file', fileInput.files[0]);
									}

									statusEl.text(ka_processing_msg).removeClass('text-danger text-success').addClass('text-info');
									$('#ka_upload_btn').prop('disabled', true);

									$.ajax({
										url: 'index.php?option=com_tjlms&task=aiknowledgeartefact.upload&tmpl=component',
										type: 'POST',
										data: formData,
										contentType: false,
										processData: false,
										dataType: 'json',
										success: function (response) {
											$('#ka_upload_btn').prop('disabled', false);

											if (response.success)
											{
												statusEl.text(response.message).removeClass('text-danger text-info').addClass('text-success');

												if (response.item)
												{
													$('#ka_list_table tbody .ka-no-items').remove();

													var $tr = $('<tr>').attr('data-id', response.item.id);
													$tr.append($('<td>').text(response.item.title));
													$tr.append($('<td>').text(response.item.source_type));

													var $badge = $('<span>')
														.addClass('ka-status-badge ka-status-' + response.item.status)
														.text(response.item.status);
													$tr.append($('<td>').append($badge));

													$tr.append($('<td>').text(response.item.created_on));

													var $actionsTd = $('<td>');

													if (response.item.status === 'processed')
													{
														var $editBtn = $('<button type="button" class="btn btn-outline-secondary btn-sm ka-edit-btn">')
															.attr('data-id', response.item.id)
															.attr('data-title', response.item.title)
															.text(ka_edit_label);
														$actionsTd.append($editBtn).append(' ');
													}

													var $deleteBtn = $('<button type="button" class="btn btn-outline-danger btn-sm ka-delete-btn">')
														.attr('data-id', response.item.id)
														.text(ka_delete_label);
													$actionsTd.append($deleteBtn);
													$tr.append($actionsTd);
													$('#ka_list_table tbody').prepend($tr);
												}

												$('#ka_title').val('');
												$('#ka_source_url').val('');
												$('#ka_source_file').val('');
											}
											else
											{
												statusEl.text(response.message).removeClass('text-info text-success').addClass('text-danger');
											}
										},
										error: function () {
											$('#ka_upload_btn').prop('disabled', false);
											statusEl.text(ka_processing_error_msg).removeClass('text-info text-success').addClass('text-danger');
										}
									});
								});

								$('#ka_list_table').on('click', '.ka-delete-btn', function () {
									var $btn = $(this);
									var $row = $btn.closest('tr');
									var itemId = $btn.data('id');
									var courseId = $('#ka_course_id').val();

									if (!window.confirm(ka_delete_confirm_msg))
									{
										return;
									}

									$btn.prop('disabled', true);

									$.ajax({
										url: 'index.php?option=com_tjlms&task=aiknowledgeartefact.delete&tmpl=component',
										type: 'POST',
										data: {
											id: itemId,
											course_id: courseId
										},
										dataType: 'json',
										success: function (response) {
											if (response.success)
											{
												$row.remove();

												if ($('#ka_list_table tbody tr').length === 0)
												{
													$('#ka_list_table tbody').append(
														'<tr class="ka-no-items"><td colspan="5"></td></tr>'
													);
													$('#ka_list_table tbody .ka-no-items td').text(ka_no_items_msg);
												}
											}
											else
											{
												$btn.prop('disabled', false);
												window.alert(response.message);
											}
										},
										error: function () {
											$btn.prop('disabled', false);
											window.alert(ka_processing_error_msg);
										}
									});
								});

								var kaEditModalEl = document.getElementById('ka_edit_modal');
								var kaEditModal = kaEditModalEl ? bootstrap.Modal.getOrCreateInstance(kaEditModalEl) : null;
								var kaEditCurrentId = null;

								$('#ka_list_table').on('click', '.ka-edit-btn', function () {
									var $btn = $(this);
									kaEditCurrentId = $btn.data('id');
									var courseId = $('#ka_course_id').val();

									$('#ka_edit_modal_title').text($btn.data('title'));
									$('#ka_edit_content').val('').prop('disabled', true);
									$('#ka_edit_save_btn').prop('disabled', true);
									$('#ka_edit_status_msg').text('').removeClass('text-danger text-success');

									if (kaEditModal)
									{
										kaEditModal.show();
									}

									$.ajax({
										url: 'index.php?option=com_tjlms&task=aiknowledgeartefact.getContent&tmpl=component',
										type: 'POST',
										data: {
											id: kaEditCurrentId,
											course_id: courseId
										},
										dataType: 'json',
										success: function (response) {
											$('#ka_edit_content').prop('disabled', false);
											$('#ka_edit_save_btn').prop('disabled', false);

											if (response.success)
											{
												$('#ka_edit_content').val(response.content);
											}
											else
											{
												$('#ka_edit_status_msg').text(response.message).addClass('text-danger');
											}
										},
										error: function () {
											$('#ka_edit_content').prop('disabled', false);
											$('#ka_edit_status_msg').text(ka_edit_load_error_msg).addClass('text-danger');
										}
									});
								});

								$('#ka_edit_save_btn').on('click', function () {
									var courseId = $('#ka_course_id').val();
									var $saveBtn = $(this);
									var $statusMsg = $('#ka_edit_status_msg');

									$saveBtn.prop('disabled', true);
									$statusMsg.text(ka_edit_saving_msg).removeClass('text-danger text-success');

									$.ajax({
										url: 'index.php?option=com_tjlms&task=aiknowledgeartefact.updateContent&tmpl=component',
										type: 'POST',
										data: {
											id: kaEditCurrentId,
											course_id: courseId,
											content: $('#ka_edit_content').val()
										},
										dataType: 'json',
										success: function (response) {
											$saveBtn.prop('disabled', false);

											if (response.success)
											{
												$statusMsg.text(response.message).removeClass('text-danger').addClass('text-success');

												if (kaEditModal)
												{
													window.setTimeout(function () {
														kaEditModal.hide();
													}, 900);
												}
											}
											else
											{
												$statusMsg.text(response.message).removeClass('text-success').addClass('text-danger');
											}
										},
										error: function () {
											$saveBtn.prop('disabled', false);
											$statusMsg.text(ka_processing_error_msg).removeClass('text-success').addClass('text-danger');
										}
									});
								});
							});
						</script>
					<?php endif; ?>

					<?php echo HTMLHelper::_('uitab.endTab'); ?>
				<?php endif; ?>

				<!--KNOWLEDGE ARTEFACT TAB ENDS-->

				<?php /*@TODO : add commened code for tjField integration*/ ?>
				<!-- Other Details tab -->
				<?php

					/*if ($this->canDo->get('core.admin')) : ?>
					<?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'otherdetails', Text::_('COM_TJLMS_OTHER_DETAILS', true)); ?>

					<?php
					if (!empty($this->item->id))
					{
						echo $this->loadTemplate('extrafields');
					}
					else
					{
					?>
						<div class="alert alert-info">
							<?php echo Text::_('COM_TJLMS_SAVE_OTHER_DETAILS_MSG');?>
						</div>
					<?php
					}
					?>
					<?php echo HTMLHelper::_('uitab.endTab'); ?>
				<?php endif; */?>
				<!-- Other Details tab Ends-->

				<?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'params', Text::_('PLG_TJLMS_SHIKA_COURSEPREREQUISITE', true)); ?>
				<?php
				// Loading joomla's params layout to show the fields and field group added for the course.
				echo LayoutHelper::render('joomla.edit.params', $this); ?>
				<?php echo HTMLHelper::_('uitab.endTab'); ?>

				<?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'options', Text::_('COM_TJLMS_FIELDSET_OPTIONS', true)); ?>
						<?php echo $this->form->renderField('metadesc'); ?>
						<?php echo $this->form->renderField('metakey'); ?>
							<?php foreach ($this->form->getGroup('params') as $field) : ?>
								<?php echo $field->renderField(); ?>
							<?php endforeach; ?>
				<?php echo HTMLHelper::_('uitab.endTab'); ?>

				<!-- Permission tab -->
				<?php if ($this->canDo->get('core.admin')) : ?>
					<?php echo HTMLHelper::_('uitab.addTab', 'myTab', 'permissions', Text::_('COM_TJLMS_FIELDSET_RULES', true)); ?>

					<?php echo $this->form->getInput('rules'); ?>
					<?php echo HTMLHelper::_('uitab.endTab'); ?>
				<?php endif; ?>
				<!-- Permission tab End-->

				<!-- Add tabs in case of only paid,extra or permission data  -->
				<?php if ($this->form_extra || $allow_paid_courses == 1 || $enable_ai == 1 || $this->canDo->get('core.admin')) : ?>

					<?php echo HTMLHelper::_('uitab.endTabSet'); ?>
				<?php endif; ?>
				<!-- Add tabs in case of only paid,extra or permission data  -->
			</div>
			</div>
		</div>
	</form>
</div> <!--techjoomla-bootstrap-->
