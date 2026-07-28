<?php
/**
 * @package     JTicketing
 * @subpackage  com_jticketing
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU GPLv2 <http://www.gnu.org/licenses/old-licenses/gpl-2.0.html>
 */

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Layout\LayoutHelper;

HTMLHelper::_('behavior.tooltip');
HTMLHelper::_('behavior.formvalidation');
HTMLHelper::_('behavior.keepalive');
HTMLHelper::_('formbehavior.chosen', 'select');
HTMLHelper::_('behavior.multiselect');
HTMLHelper::_('behavior.modal', 'a.modal');
HTMLHelper::script('administrator/components/com_tjfields/assets/js/tjfields.js');

$mainframe     = JFactory::getApplication();
$isAdmin       = 0;
$adminApproval = 0;

if ($this->allowedToCreate == 1)
{
	if ($this->checkVendorApproval)
	{
		?>
		<div id="jtwrap" class="tjBs3 custom-create-event">
			<?php
			if ($this->integration != 2)
			{
				?>
				<div class="alert alert-info alert-help-inline">
					<?php echo Text::_('COMJTICKETING_INTEGRATION_NATIVE_NOTICE');?>
				</div>
				<?php
				return false;
			}
			else
			{
				?>
				<div id="eventform1" class="row">
					<div class="col-xs-12">
						<div class="page-header">
							<h2>
								<?php
								if ($this->item->id)
								{
									echo Text::_('COM_JTICKETING_EDIT_EVENT');
									echo ':&nbsp' . $this->item->title;
								}
								else
								{
									echo Text::_('COM_JTICKETING_CREATE_NEW_EVENT');
								}
								?>
							</h2>
						</div>

						<?php
						$params              = JComponentHelper::getParams('com_jticketing');
						$handle_transactions = $params->get('handle_transactions');
						$adaptivePayment     = $params->get('gateways');

						if (($this->checkGatewayDetails == "true" && ($this->handle_transactions == 1 || in_array('adaptive_paypal', $this->adaptivePayment))) && $this->vendorCheck)
						{
							?>
							<div class="alert alert-warning">
								<?php
								$vendor_id = $this->vendorCheck;
								$link = 'index.php?option=com_tjvendors&view=vendor&layout=profile&client=com_jticketing';
								echo Text::_('COM_JTICKETING_PAYMENT_DETAILS_ERROR_MSG1');

								$itemid = JT::utilities()->getItemId($link);?>

								<a href="<?php echo JRoute::_($link . '&itemId=' . $itemid . '&vendor_id=' . $vendor_id, false); ?>" target="_blank">
									<?php echo Text::_('COM_JTICKETING_VENDOR_FORM_LINK'); ?>
								</a>

								<?php echo Text::_('COM_JTICKETING_PAYMENT_DETAILS_ERROR_MSG2'); ?>
							</div>
						<?php
						}
						?>

						<ul class="nav nav-tabs d-flex eventForm__tab text-uppercase">
							<li class="active">
								<a data-toggle="tab" href="#tab1">
									<h4 class="mt-0">
										<?php echo Text::_('COM_JTICKETING_EVENT_TAB_DETAILS');?>
									</h4>
								</a>
							</li>

							<li>
								<a data-toggle="tab" href="#tab2">
									<h4 class="mt-0">
										<?php echo Text::_('COM_JTICKETING_EVENT_TAB_TICKET_TYPES');?>
									</h4>
								</a>
							</li>

							<?php
							if ($this->collect_attendee_info_checkout)
							{
								?>
								<li>
									<a data-toggle="tab" href="#tab3">
										<h4 class="mt-0">
											<?php echo Text::_('COM_JTICKETING_EVENT_TAB_EXTRA_FIELDS_ATTENDEE');?>
										</h4>
									</a>
								</li>
								<?php
							}
							?>

							<?php
							if ($this->form_extra)
							{
								?>
								<li>
									<a data-toggle="tab" href="#tab4">
										<h4 class="mt-0">
											<?php echo Text::_('COM_JTICKETING_EVENT_TAB_EXTRA_FIELDS');?>
										</h4>
									</a>
								</li>
								<?php
							}
							?>

							<li>
								<a data-toggle="tab" href="#tab5">
									<h4 class="mt-0">
										<?php echo Text::_('COM_JTICKETING_EVENT_GALLERY');?>
									</h4>
								</a>
							</li>
						</ul>

						<form id="adminForm" name="adminForm" action="" method="post" class="form-validate form-horizontal" enctype="multipart/form-data">
							<!--Tab Container start-->
							<div class="tab__container tab-content custom-form-style">
								<!--tab 1 start-->
								<div id="tab1" class="active tab-pane fade in mb-15">
									<div class="panel-group" id="accordion">
										<div class="panel panel-default">
											<div class="panel-heading">
												<h4 class="panel-title">
													<a data-toggle="collapse" data-parent="#accordion" href="#collapseBasicDetails">
														<?php echo JText::_('COM_JTICKETING_EVENT_TAB_BASIC');?>
													<i class="fa fa-angle-double-down pull-right" aria-hidden="true">
													</i>
													</a>
												</h4>
											</div>
											<div id="collapseBasicDetails" class="panel-collapse collapse in">
												<div class="panel-body basicDetails">
												<p>
													<?php echo $this->loadTemplate('details');?>
												</p>
												</div>
											</div>
										</div>

										<div class="panel panel-default">
											<div class="panel-heading">
												<h4 class="panel-title">
													<a data-toggle="collapse" data-parent="#accordion" href="#collapseEventLocation">
														<?php echo JText::_('COM_JTICKETING_EVENT_TAB_LOCATION');?>
														<i class="fa fa-angle-double-down pull-right" aria-hidden="true"></i>
													</a>
												</h4>
											</div>
											<div id="collapseEventLocation" class="panel-collapse collapse">
												<div class="panel-body">
												<p>
													<?php echo $this->loadTemplate('location');?>
												</p>
												</div>
											</div>
										</div>

										<div class="panel panel-default">
											<div class="panel-heading">
												<h4 class="panel-title">
													<a data-toggle="collapse" data-parent="#accordion" href="#collapseEventTimeDetails">
														<?php echo JText::_('COM_JTICKETING_EVENT_TAB_TIME');?>
														<i class="fa fa-angle-double-down pull-right" aria-hidden="true"></i>
													</a>
												</h4>
											</div>
											<div id="collapseEventTimeDetails" class="panel-collapse collapse">
												<div class="panel-body eventBooking">
												<p>
													<?php echo $this->loadTemplate('booking');?>
												</p>
												</div>
											</div>
										</div>
									</div>
								</div>
								<!--tab 1 end-->

								<!--tab 2 start-->
								<div id="tab2" class="tab-pane fade event_details_form">
									<?php echo $this->form->getInput('tickettypes'); ?>
									<div class="row">
										<div class="col-sm-12">
											<?php
											if ($this->params->get('siteadmin_comm_per') > 0 || $this->params->get('siteadmin_comm_flat') > 0)
											{
												?>
												<div id="commission">
													<span class="help-inline">
														<strong>
															<?php echo Text::sprintf('COMMISSION_DEDUCTED_NOT_PERCENT', $this->params->get('siteadmin_comm_per'), '%');?>
														</strong>
													</span>

													<?php
													if ($this->params->get('siteadmin_comm_flat') > 0)
													{
														?>
														<span class="help-inline">
															<strong>
																<?php echo Text::sprintf('COMMISSION_DEDUCTED_NOT_FLAT', $this->params->get('siteadmin_comm_flat'), $this->params->get('currency'));?>
															</strong>
														</span>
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
								<!--tab 2 end-->

								<!--tab 3 start-->
								<?php
								if ($this->collect_attendee_info_checkout)
								{
									?>
									<div id="tab3" class="tab-pane fade">
										<?php echo $this->loadTemplate('attendee_core_fields'); ?>
									</div>
									<?php
								}
								?>
								<!--tab 3 end-->

								<!--tab 4 start-->
								<?php
								if ($this->form_extra)
								{
									?>
									<div id="tab4" class="tab-pane fade">
										<?php
										if (empty($this->item->id))
										{
											?>
											<div class="alert alert-info">
												<?php echo Text::_('COM_JTICKETING_EVENT_EXTRA_DETAILS_SAVE_PROD_MSG');?>
											</div>
											<?php
										}
										else
										{
											echo $this->loadTemplate('extrafields');
										}
										?>
									</div>
									<?php
								}
								?>
								<!--tab 4 end-->

								<!--tab 5 start-->
								<div id="tab5" class="tab-pane fade">
									<div class="gallery-tab-cover">
										<div class="event-gallery-option panel-default form-panel jticketing_container">
											<div class="com_jticketing_repeating_block panel panel-default">
												<div class="panel-heading">
													<?php echo Text::_('COM_JTICKETING_CREATE_EVENT_IMAGE_UPLOAD');?>
												</div>
												<div class="form-group p-10 mt-20">
													<div class="upload_file">
														<div class="col-sm-2 col-xs-12 control-label ">
															<?php echo $this->form->getLabel('gallery_file'); ?>
														</div>
														<div class="col-sm-10 col-xs-12 upload_file_gal">
															<?php echo $this->form->getInput('gallery_file'); ?>
														</div>
													</div>
												</div>
											</div>
										</div>

										<div class="event-gallery-option panel-default form-panel jticketing_container">
											<div class="com_jticketing_repeating_block panel panel-default">
												<div class="panel-heading">
													<?php echo JText::_('COM_JTICKETING_CREATE_EVENT_VIDEO_UPLOAD');?>
												</div>
												<div class="form-group p-10 mt-20">
													<div class="col-xs-12 d-flex">
														<?php echo $this->form->renderField('gallery_link'); ?>
														<div class="ml-10 gallary__validateBtn">
															<input type="button"
																class="gallary__video btn btn-primary"
																onclick="tjMediaFile.validateFile(this,1, <?php echo $isAdmin;?>,'eventform')"
														value="<?php echo Text::_('COM_TJMEDIA_ADD_VIDEO_LINK');?>">
														</div>
													</div>
												</div>
											</div>
										</div>
									</div>

									<div class="mb-15">
										<ul class="gallary__media thumbnails list-inline">
											<li class="gallary__media--li hide valign-top mb-15">
												<i class="close mr-5" onclick="tjMediaFile.tjMediaGallery.deleteMedia(this, <?php echo $isAdmin;?>, <?php if (!empty($this->item->id)) {echo $this->item->id;}else{echo "0";}?>, 'eventform');return false;">×</i>

												<?php HTMLHelper::_('jquery.token'); ?>

												<input type="hidden" name="jform[gallery_file][media][]" class="media_field_value" value="">
												<div class="thumbnail mb-0"></div>
											</li>
										</ul>
									</div>
								</div>
								<!--tab 5 end-->
							</div>
							<!--Tab Container closed-->

							<div class="mt-10">
								<button type="button" class="btn btn-default btn-primary com_jticketing_margin validate"
								onclick="Joomla.submitbutton('eventform.save')">
									<span><?php echo Text::_('JSUBMIT'); ?></span>
								</button>

								<button type="button" class="btn btn-default com_jticketing_margin"
								onclick="Joomla.submitbutton('eventform.cancel')">
									<span><?php echo Text::_('JCANCEL'); ?></span>
								</button>
							</div>

							<input type="hidden" name="option" value="com_jticketing" />
							<input type="hidden" name="task" id="task" value="eventform.save" />

							<input type="hidden" name="id"
								value="<?php if (!empty($this->item->id)) echo $this->item->id; ?>"/>

							<input type="hidden" name="jform[id]"
								value="<?php if (!empty($this->item->id)) echo $this->item->id;?>"/>

							<input type="hidden" name="jform[created_by]"
								value="<?php echo $this->item->created_by ? $this->item->created_by:JFactory::getUser()->id;?>" />

							<?php echo HTMLHelper::_('form.token'); ?>
						</form>
					</div>
				</div>
				<?php
			}
			?>
		</div>
		<?php
	}
	else
	{
		?>
		<div class="alert alert-info">
			<?php echo Text::_('COM_JTICKETING_VENDOR_NOT_APPROVED_MESSAGE');?>
		</div>
		<?php
	}
}
else
{
	?>
	<div class="alert alert-info alert-help-inline">
		<?php echo Text::_('COM_JTICKETING_VENDOR_ENFORCEMENT_ERROR');?>
		<?php echo Text::_('COM_JTICKETING_VENDOR_ENFORCEMENT_EVENT_REDIRECT_MESSAGE');?>
	</div>

	<div>
		<a href="<?php echo JRoute::_('index.php?option=com_tjvendors&view=vendor&layout=edit&client=com_jticketing');?>" target="_blank" >
			<button class="btn btn-primary">
				<?php echo Text::_('COM_JTICKETING_VENDOR_ENFORCEMENT_EVENT_REDIRECT_LINK'); ?>
			</button>
		</a>
	</div>
	<?php
}


$mediaGalleryObj = 0;

if (!empty($this->item->gallery))
{
	$mediaGalleryObj = json_encode($this->item->gallery);
}
?>

<script type="text/javascript">
	var existing_url = '<?php echo $this->event->getOnlineEventId(); ?>';
	var silentVendor = '<?php echo $this->silentVendor; ?>';
	var eventId = '<?php echo $this->item->id; ?>';

	<?php
	if ($this->item->venue != 0)
	{
		?>
		var venueName = "<?php echo htmlspecialchars($this->venueName);?>";
		<?php
	}
	?>

	var root_url = '<?php echo JUri::root(); ?>';
	var venueId = '<?php echo $this->venueId;?>';
	var mediaSize = '<?php echo $this->mediaSize;?>';
	var mediaGallery = <?php echo $mediaGalleryObj;?>;
	var galleryImage = '<?php echo $this->eventGalleryImage;?>';
	var eventMainImage = '<?php echo $this->eventMainImage;?>';
	var enableOnlineEvents = '<?php echo $this->onlineEvents;?>';
	var jticketing_baseurl = '<?php echo JUri::root(); ?>';
	var enableOnlineVenues = '<?php echo $this->enableOnlineVenues;?>';
	var descriptionError = '<?php echo Text::_('COM_JTICKETING_EMPTY_DESCRIPTION_ERROR');?>';
	var vendor_id = '<?php echo $this->vendorCheck;?>';
	var selectedVenue = '<?php echo $this->item->venue;?>';
	var tncForCreateEvent = '<?php echo $this->tncForCreateEvent;?>';
	var oldEventStartDate = "<?php echo HTMLHelper::date($this->item->startdate,'Y-m-d H:i', true);?>";
	var oldEventEndDate = "<?php echo HTMLHelper::date($this->item->enddate,'Y-m-d H:i', true);?>";
	jtSite.eventform.initEventJs();
	validation.positiveNumber();
</script>

<?php
if (!$this->accessLevel)
{
	?>
	<style>
		.subform-repeatable-group .form-group:last-child {
			display: none;
		}
		.chzn-container {
			display: none;
		}
	</style>
	<?php
}
$ticketAccess = JT::config()->get('ticket_access');
$document = Factory::getDocument();
$document->addScriptDeclaration('var ticketAccessState = "' . $ticketAccess . '";');?>
<script type="text/javascript">
	jQuery(document).ready(function () {
		jQuery(".custom-form-style input").addClass("form-control");
		jQuery(".custom-form-style input[type='radio']").removeClass("form-control");
		jQuery(".gallary__video").removeClass("form-control");
	});
	
	jQuery(".custom-form-style select").addClass("d-block");
	jQuery(".custom-form-style select").addClass("form-control");
	jQuery(".custom-form-style textarea").addClass("form-control");
</script>
