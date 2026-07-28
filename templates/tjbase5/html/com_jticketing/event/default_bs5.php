<?php
/**
 * @package     JTicketing
 * @subpackage  com_jticketing
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access to this file
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

HTMLHelper::_('bootstrap.renderModal', 'a.tjmodal');
HTMLHelper::_('stylesheet', 'media/jui/css/bootstrap.min.css', false);
HTMLHelper::_('jquery.token');
jimport('techjoomla.common');
$this->techjoomlacommon = new TechjoomlaCommon;
$jticketingMainHelper   = new jticketingmainhelper;
JticketingCommonHelper::getLanguageConstant();
$eventUrl        = 'index.php?option=com_jticketing&view=event&id=' . (int) $this->item->id;
$eventUrl        = Uri::root() . substr(Route::_($eventUrl), strlen(Uri::base(true)) + 1);
$document        = Factory::getDocument();
$currentDateTime = Factory::getDate()->toSql();

BaseDatabaseModel::addIncludePath(JPATH_SITE . '/components/com_jlike/models');
$jlikemodel    = BaseDatabaseModel::getInstance('jlike_Likes', 'JlikeModel', array('ignore_request' => true));
$commentsCount = $jlikemodel->getCommentsCount($this->item->id, 'com_jticketing.event', '0', '');

if (is_array($commentsCount))
{
	$commentsCount = $commentsCount[0];
}

// Load Chart Javascript Files.
$document->addScript(Uri::root(true) . '/media/com_jticketing/vendors/js/Chart.min.js');
$document->addscript(Uri::root(true) . '/media/com_jticketing/vendors/js/jquery.countdown.min.js');
HTMLHelper::_('jquery.token');

if ($this->params->get('social_sharing'))
{
	$eventDesc = 'social_sharing_enable';
}

if ($this->item->image)
{
	$imagePath = $this->item->image->media;
}
else
{
	$imagePath = Route::_(Uri::base() . 'media/com_jticketing/images/default-event-image.png');
}
?>
<div class="tjBs3" id="jtwrap">
<div class="deatil-page">
	<div class="row ">
		<div class="container">
			<div class="col-xs-12 col-md-12">
				<div class="row course_inner relative">
					<!-- Event image section opens -->

					<div class="col-xs-12 col-sm-4">
						<div class="relative course-image mb-10" style="background-image: url('<?php echo $imagePath;?>');" itemprop="image" alt="<?php echo $course->title;?>">
							<div class="pin__details pin__details--top relative">
								<!-- <div class="cat">
									<?php
										 echo $this->escape($this->item->category_id_title);
									?>
								</div> -->
								<div class="pull-right fs-13">
									<!----Price---->
									<div class="eventDetails-price">
										<?php
										if (($this->item->eventPriceMaxValue == $this->item->eventPriceMinValue) AND (($this->item->eventPriceMaxValue == 0)
													AND ($this->item->eventPriceMinValue == 0)))
										{
												?>
											<span>
												<?php echo strtoupper(Text::_('COM_JTICKETING_ONLY_FREE_TICKET_TYPE'));?>
										</span>
											<?php
										}
										elseif (($this->item->eventPriceMaxValue == $this->item->eventPriceMinValue) AND
													(($this->item->eventPriceMaxValue != 0) AND ($this->item->eventPriceMinValue != 0)))
										{
											?>
											<span>
												<?php echo $jticketingMainHelper->getFormattedPrice(($this->item->eventPriceMaxValue), $this->params['currency']);?>
										</span>
											<?php
										}
										elseif (($this->item->eventPriceMaxValue == 1) AND ($this->item->eventPriceMinValue == -1))
										{
											?>
											<span>
												<?php echo strtoupper(Text::_('COM_JTICKETING_HOUSEFULL_TICKET_TYPE'));?>
										</span>
											<?php
										}
										else
										{
											?>
											<span>
												<?php
												echo $jticketingMainHelper->getFormattedPrice(($this->item->eventPriceMinValue), $this->params->get('currency'));
												echo ' - ';
												echo $jticketingMainHelper->getFormattedPrice(($this->item->eventPriceMaxValue), $this->params->get('currency'));
														?>
											</span>
											<?php
										}
										?>
									</div>
									<!----Price end---->
								</div>
							</div>
						</div>
					</div>
					<!-- Event image section ends -->

					<!-- Event desc section ends -->
					<div class="course-desc col-xs-12 col-sm-8 pl-5">
						<h1 itemprop="name" class="course-title my-0">
						<?php
							if ($this->item->created_by == $this->userid)
							{
								$editEventlink = Route::_('index.php?option=com_jticketing&task=eventform.edit&id=' . $this->item->id . '&Itemid=' . $this->createEventItemid, false);
								?>

									<a id="eventEdit" href="<?php echo $editEventlink?>" title="<?php echo Text::_('COM_JTICKETING_EDIT_EVENT_LINK')?>">
											<?php echo $this->escape($this->item->title);?>
									<small>
										<i class="fa fa-pencil-square-o" aria-hidden="true"></i>
									</small>
									</a>
								<?php
							}
							else
							{
								echo $this->escape($this->item->title);
							}
						?>
						</h1>

						<div class="course-date txt-upper mb-10">
							<!-- dummy div -->
							<?php

								if ($this->item->startdate > $currentDateTime)
								{ ?>
									<span>TRAINING | Starts On :
										<?php echo $eventStartDate = HTMLHelper::Date($this->item->startdate, Text::_('DATE_FORMAT_LC2'));?>
									</span>
								<?php }
								else
								{ ?>
									<span>TRAINING | Started On :
										<?php echo $eventStartDate = HTMLHelper::Date($this->item->startdate, Text::_('DATE_FORMAT_LC2'));?>
									</span>
								<?php }
							?>
							<span>
								<img class="d-inline ml-10 valign-base invert" src="<?php echo Uri::root();?>templates/tjbase5/assets/custom/images/assets/enrolled-users.svg"/>
								<?php echo $this->item->eventAttendeeCount; ?></span>
						</div>

						<div class="shrink-div">
							<p class="short_desc text-break <?php echo $eventDesc; ?>">
								<?php
									 if(strlen($this->item->long_description) >= 130)
										echo substr(strip_tags($this->item->long_description), 0, 130).'...';
									else
										echo strip_tags($this->item->long_description);
								?>
							</p>
						</div>

						<!-- Action Button code Start-->
						<div class="row resume-module">
							<div class="col-xs-12 my-10 shrink-div font-bold">
								<?php
								$this->currentTime = Factory::getDate()->toSql();

								if ($this->item->booking_start_date > $this->currentTime)
								{
									echo Text::_('COM_JTICKETING_EVENTS_BOOKING_WILL_START');
									//echo $bookingStartDate = HTMLHelper::date($this->item->booking_start_date, Text::_('DATE_FORMAT_LC2'));
									echo $bookingStartDate = $this->utilities->getFormatedDate($this->item->booking_start_date);
								}
								elseif ($this->item->booking_end_date != '0000-00-00 00:00:00' && $this->item->booking_end_date < $this->currentTime)
								{
									echo Text::_('COM_JTICKETING_EVENTS_BOOKING_IS_CLOSED');
								}
								elseif ($this->item->booking_end_date != '0000-00-00 00:00:00')
								{
									echo Text::_('COM_JTICKETING_EVENTS_BOOKING_WILL_CLOSED');
									//echo $bookingEndDate = HTMLHelper::date($this->item->booking_end_date, Text::_('DATE_FORMAT_LC2'));
									echo $bookingEndDate = $this->utilities->getFormatedDate($this->item->booking_end_date);
								}
								?>
							</div>
							<div class="ticketBookBtn course-plans col-xs-12 d-flex">
								<span>
								<?php echo LayoutHelper::render('event.actions', $this->event); ?>
								</span>
								<!--Like Dislike Option-->
								<div class="jtevent-likes" id="jlike-container">
								<?php
								if (file_exists(JPATH_SITE . '/' . 'components/com_jlike/helper.php'))
								{
									$showComments                 = -1;
									$showLikeButtons              = 1;
									$jLikeUrl                     = 'index.php?option=com_jticketing&view=event&id=' . (int) $this->item->id;
									$jTicketingIntegrationsHelper = new JTicketingIntegrationsHelper;
									$jlikeHtml                    = $jTicketingIntegrationsHelper->DisplayjlikeButton(
									$eventUrl, $this->item->id, $this->escape($this->item->title), $showComments, $showLikeButtons
									);

									if ($jlikeHtml)
									{
										echo $jlikeHtml;
									}
								}
								?>
								</div>
							</div>

							<!--Sharing Option start-->
							<div class="d-inline col-xs-12">
								<?php
								if ($this->params->get('social_sharing'))
								{
									echo '<div id="fb-root"></div>';
									$fbLikeTweet = Uri::root() . 'media/com_jticketing/js/fblike.js';
									echo "<script type='text/javascript' src='" . $fbLikeTweet . "'></script>";

									// Set metadata
									$config   = Factory::getConfig();
									$siteName = $config->get('sitename');
									$document->addCustomTag('<meta property="og:title" content="' . $this->escape($this->item->title) . '" />');
									$document->addCustomTag('<meta property="og:image" content="' . $imagePath . '" />');
									$document->addCustomTag('<meta property="og:url" content="' . $eventUrl . '" />');
									$document->addCustomTag('<meta property="og:description" content="' . nl2br($this->escape($this->item->short_description)) . '" />');
									$document->addCustomTag('<meta property="og:site_name" content="' . $this->siteName . '" />');
									$document->addCustomTag('<meta property="og:type" content="event" />');
									$pid = $this->params->get('addthis_publishid');

									if ($this->params->get('social_shring_type') == 'addthis')
									{
										$addThisShare = '
										<div class="addthis_toolbox addthis_default_style">
										<a class="addthis_button_facebook_like" fb:like:layout="button_count" class="addthis_button" addthis:url="' . $eventUrl . '"></a>
										<a class="addthis_button_google_plusone" g:plusone:size="medium" class="addthis_button" addthis:url="' . $eventUrl . '"></a>
										<a class="addthis_button_tweet" class="addthis_button" addthis:url="' . $eventUrl . '"></a>
										<a class="addthis_button_pinterest_pinit" class="addthis_button" addthis:url="' . $eventUrl . '"></a>
										<a class="addthis_counter addthis_pill_style" class="addthis_button" addthis:url="' . $eventUrl . '"></a>
										</div>
										<script type="text/javascript">
											var addthis_config ={ pubid: "' . $pid . '"};
										</script>
										<script type="text/javascript" src="//s7.addthis.com/js/300/addthis_widget.js#pubid="' . $pid . '"></script>';

										$addThisJs = 'http://s7.addthis.com/js/300/addthis_widget.js';
										$this->techjoomlacommon->loadScriptOnce($addThisJs);

										/*output all social sharing buttons*/
										echo' <div id="rr" style="">
											<div class="social_share_container">
											<div class="social_share_container_inner">' .
												$addThisShare .
											'</div>
										</div>
										</div>
										';
									}
									else
									{
										echo '<div class="com_jticketing_horizontal_social_buttons mr-10 mt-5">';
										echo '<div class="float-left">
												<div class="fb-like" style=" display: inline-grid" data-href="' . $eventUrl . '" data-send="true" data-layout="button_count" data-width="450" data-show-faces="true">
												</div>
											  </div>';

										echo '<div class="float-left">
												&nbsp; <div class="g-plus" data-action="share" data-annotation="bubble" data-href="' . $eventUrl . '"></div>
											  </div>';
										echo '<div class="float-left">
													&nbsp; <a href="https://twitter.com/share" class="twitter-share-button" data-url="' . $eventUrl . '" data-counturl="' . $eventUrl . '"  data-lang="en">Tweet</a>
												  </div>';
										echo '</div>
											<div class="com_jticketing_clear_both"></div>';
									}
								}
								?>
								<div class="clearfix"></div>


							</div>
							<!--Sharing Option End-->

							<!-- dummy like btn -->
			<!--
							<i class="fa fa-thumbs-o-up pr-5 ml-20" aria-hidden="true"></i>
							<small>74</small>
			-->
						</div>

						<!--Action Button code end here-->
						<!--Event date, name, organizer, book button end -->

						<div class="clearfix"></div>
					</div>
					<!-- Event desc section ends -->
				</div>

			</div>
		</div>
	</div>
	<div class="row eventDetails-body">
		<!--Event information tabs - Description, activity, attendees, media-->
		<div class="tabs">
			<ul class="nav nav-tabs d-flex eventForm__tab " id="eventTab">
			<?php
				$activeClass          = "active";
				$activeContainerClass = "active tab-pane fade in active show";

				//if ($this->item->long_description)
				{
					?>
					<li>
						<a data-bs-toggle="tab" href="#tab1" class="active">
							<img class="invert hidden-sm hidden-md hidden-lg" src="<?php echo Uri::root();?>templates/tjbase5/assets/custom/images/assets/overview-icon.svg"/>
							<span class="hidden-xs">Overview</span>
						</a>
					</li>
					<?php
					$activeClass = "";
				}
				?>
				<?php if ($this->item->online_events == '0')
				{
					?>
				  <li>
					<a data-bs-toggle="tab" href="#tab2" class="<?php echo $activeClass;?>">
						<img class="invert hidden-sm hidden-md hidden-lg" src="<?php echo Uri::root();?>templates/tjbase5/assets/custom/images/assets/Locationicon.svg"/>
						<span class="hidden-xs">Location</span>
					</a>
				  </li>
				<?php
				} ?>
			  <?php
				if ($this->item->allow_view_attendee == 1 && count((array) $this->item->eventAttendeeInfo) > 0)
				{
				?>
				<li>
					<a data-bs-toggle="tab" href="#tab3">
						<i class="fa fa-info visible-xs"></i>
						<span class="hidden-xs"><?php echo Text::_('COM_JTICKETING_EVENT_ATTENDEE');?></span>
					</a>
				</li>
			<?php
				}

				if (isset($this->item->gallery))
				{
				?>
				<li>
					<a data-bs-toggle="tab" href="#tab4">
						<img class="invert hidden-sm hidden-md hidden-lg" src="<?php echo Uri::root();?>templates/tjbase5/assets/custom/images/assets/gallery.svg"/>
						<span class="hidden-xs"><?php echo Text::_('COM_JTICKETING_EVENT_GALLERY');?></span>
					</a>
				</li>
			<?php
				}

				if (count((array) $this->extraData))
				{
				?>
				<li>
					<a data-bs-toggle="tab" href="#tab5">
						<i class="fa fa-info visible-xs"></i>
						<span class="hidden-xs"><?php echo Text::_('COM_JTICKETING_EVENT_ADDITIONAL_INFO');?></span>
					</a>
				</li>
			<?php
				}

				if (!empty($this->item->venueGallery))
				{
				?>
				<li>
					<a data-bs-toggle="tab" href="#tab6">
						<img class="invert hidden-sm hidden-md hidden-lg" src="<?php echo Uri::root();?>templates/tjbase5/assets/custom/images/assets/gallery.svg"/>
						<span class="hidden-xs"><?php echo Text::_('COM_JTICKETING_VENUE_GALLERY');?></span>
					</a>
				</li>
			<?php
				}
				?>

				<li>
					<a data-bs-toggle="tab" href="#tab7">
						<img class="invert" width="18" src="<?php echo JUri::root();?>templates/tjbase5/assets/custom/images/assets/chat-msg.svg">
						<span class="hidden-xs">Discussions <span id="total_comments" class="ml-0"><?php echo $commentsCount != 0 ? "(" . sprintf("%02d", $commentsCount) . ")" : ""; ?></span>

					</a>
				</li>

<!--
				<li>
					<a data-bs-toggle="tab" href="#tab8">
						<i class="fa fa-info visible-xs"></i>
						<span class="hidden-xs"><?php echo Text::_('COM_JTICKETING_EVENT_ACTIVITY');?></span>
					</a>
				</li>
-->
			</ul>

			<div class="tab__container tab-content overflow-hidden container mt-20">
				<!-- Overview tab -->
				<div id="tab1" class="tab-pane overview mt-25 <?php echo $activeContainerClass; ?>">
					<div class="row">
						<div class="col-xs-12 col-sm-8 overview__main">
						    <div class="overview-main-container">
							<?php
							if (!empty(trim($this->item->long_description)))
							{
							?>
								<h6 class="font-600">OVERVIEW</h6>
								<div class="tabs-longdesc">
									<!-- #tab1 Description start -->
									<div class="long_desc">
										<?php echo $this->item->long_description; ?>
									</div>
								</div>
								<hr class="hr hr-condensed"/>
							<?php
							$activeContainerClass = "tab-pane fade";
							}
							?>

							<!--Event tags if no description-->
							<div class="row">
								<div class="col-xs-12">

										<?php
										if (empty($this->item->long_description) && $this->enable_tags == 1
											&& $this->redirect_tags_to_events == 0 && !empty($this->item->tags->itemTags))
										{
											?>
											<?php $this->item->tagLayout = new FileLayout('joomla.content.tags');?>
											<?php echo ($this->item->tagLayout->render($this->item->tags->itemTags));?>
											<?php
										}

										if (empty($this->item->long_description) && $this->enable_tags == 1
											&& $this->redirect_tags_to_events == 1 && !empty($this->item->tags->itemTags))
										{
											?>
											<div class="tags">
												<ul class="tags inline list-unstyled d-flex">
												<?php
												foreach ($this->item->tags->itemTags as $key => $tag)
												{
													$url = 'index.php?option=com_jticketing&view=events&layout=default';

													// Get itemid
													$itemId = JT::utilities()->getItemId($url);
													$href   = Route::_(Uri::base(true) . '/index.php?option=com_jticketing&view=events&layout=default&filter[tags]=' . $tag->tag_id . '&Itemid=' . $itemId);
													?>

													<li class="tag-2 tag-list<?php echo $key; ?>" itemprop="keywords">
														<a href="<?php echo $href; ?>" class="label label-info br-10 mr-5">
															<?php echo $tag->title;?>
														</a>
													</li>
													<?php
												}
												?>
												</ul>
											</div>
										<?php
										}
										?>

								</div>
							</div>
							<!--Event tags if no description-->

							<!--Event tags-->
							<div class="row">
								<div class="col-xs-12">

									<?php
									if ($this->enable_tags == 1 && $this->redirect_tags_to_events == 0 && !empty($this->item->tags->itemTags))
									{
										?>
										<?php $this->item->tagLayout = new FileLayout('joomla.content.tags');?>
										<?php echo ($this->item->tagLayout->render($this->item->tags->itemTags));?>
										<?php
									}

									if ($this->enable_tags == 1 && $this->redirect_tags_to_events == 1 && !empty($this->item->tags->itemTags))
									{
										?>
										<div class="tags">
											<ul class="tags inline list-unstyled d-flex">
											<?php
											foreach ($this->item->tags->itemTags as $key => $tag)
											{
												$url = 'index.php?option=com_jticketing&view=events&layout=default';

												// Get itemid
												$itemId = JT::utilities()->getItemId($url);
												$href   = Route::_(Uri::base(true) . '/index.php?option=com_jticketing&view=events&layout=default&filter[tags]=' . $tag->tag_id . '&Itemid=' . $itemId);
												?>
												<li class="tag-2 tag-list<?php echo $key; ?>" itemprop="keywords">
													<a href="<?php echo $href; ?>" class="label label-info br-10 mr-5">
														<?php echo $tag->title;?>
													</a>
												</li>
												<?php
											}
											?>
											</ul>
										</div>
									<?php
									}
									?>

								</div>
							</div>
							<!--Event tags end-->
                            </div>
						</div>

						<div class="col-xs-12 col-sm-4 overview__inst">
							<!--Event Organizer start-->

								<h6 class="font-600 py-10 px-0">INSTRUCTORS</h6>
								<div class="col-xs-3 organizer-profile px-5 center col-md-2">
								<?php
									if ($this->item->organizerAvatar)
									{
										$profileImg = $this->item->organizerAvatar;
									}
									else
									{
										$profileImg = Uri::root(true) . '/media/com_jticketing/images/default_avatar.png';
									}
									?>
									<img src="<?php echo $profileImg; ?>" class="img-circle img-responsive" alt="<?php echo Text::_('COM_JTICKETING_EVENT_OWNER_AVATAR')?>">
								</div>
								<div class="col-xs-9 text-muted pl-10">
								<?php
									$userinfo = Factory::getUser($this->item->created_by);
									echo $userinfo->name; ?>


								<?php
									if ($this->item->organizerProfileUrl)
									{
										echo '<br>';
										$url = 'index.php?option=com_jticketing&view=events&layout=default';

										// Get itemid
										$itemId = JT::utilities()->getItemId($url);
										$href   = Route::_(Uri::base(true) . '/index.php?option=com_jticketing&view=events&layout=default&filter_creator=' . $this->item->created_by . '&Itemid=' . $itemId);
										?>
										<a href="<?php echo $href; ?>">
										<?php echo "Event by " . $userinfo->name; ?>
										</a>
								<?php
									}
									?>
								</div>
							<!--Event Organizer end-->

							<!--Event location and time-->
							<?php //echo $this->loadTemplate("eventdatetime"); ?>
							<!--Event location and time-->
						</div>

					</div>
				</div>
				<!-- #tab1 Description End-->

				<!-- #tab2 Activity start -->
				<div id="tab2" class="tab-pane fade mt-25">
					<div class="col-xs-12 mt-30">
						<!---Map-->
						<?php
							if ($this->item->online_events == '0' && !empty(JT::config()->get('google_map_api_key')))
							{
								//print_r($this->venueAddress);die;
								//print_r($this->item);die('aaaaaa');
								$address = $this->item->venue > 0 ? $this->venueAddress : $this->item->location;
								?>
								
								<div id="jticketing-event-map" class="responsive-embed responsive-embed-21by9">
									<div id="evnetGoogleMapLocation">
										<iframe width="100%" src="https://www.google.com/maps/embed/v1/place?key=<?php echo $this->params->get('google_map_api_key'); ?>&q=<?php echo $this->escape($address); ?>" allowfullscreen>
										</iframe>
									</div>
								</div>
								<?php
							}
							?>
						<!---Map end-->
					</div>
				</div>
				<!-- #tab2 Activity End-->

				<!-- #tab3 attendee start -->
				<div id="tab3" class="tab-pane fade mt-25">
					<?php echo $this->loadTemplate("attendee"); ?>
				</div>
				<!-- #tab3 attendee End-->

				<!-- #tab4 event gallery start -->
				<div id="tab4" class="tab-pane fade">
					<?php echo $this->loadTemplate("gallery"); ?>
				</div>
				<!-- #tab4 event gallery End -->

				<!-- #tab5 extrafields start -->
				<div id="tab5" class="tab-pane fade">
					<?php echo $this->loadTemplate("extrafields"); ?>
				</div>
				<!-- #tab5 extrafields End -->

				<!-- #tab6 venuegallery start -->
				<div id="tab6" class="tab-pane fade">
					<?php echo $this->loadTemplate("venuegallery"); ?>
				</div>
				<!-- #tab6 venuegallery End -->

				<!-- #tab7 comment start -->
				<div id="tab7" class="tab-pane fade">
					<!--Comment start -->
					<div class="courseComment">
					<?php
						// Integration with Jlike
						if (file_exists(JPATH_SITE . '/components/com_jlike/helper.php'))
						{
							$showComments                 = 1;
							$showLikeButtons              = -1;
							$jLikeUrl                     = 'index.php?option=com_jticketing&view=event&id=' . (int) $this->item->id;
							$jTicketingIntegrationsHelper = new JTicketingIntegrationsHelper;
							$jlikeHtml                    = $jTicketingIntegrationsHelper->DisplayjlikeButton(
									$jLikeUrl, $this->item->id, $this->escape($this->item->title), $showComments, $showLikeButtons
									);

							if ($jlikeHtml)
							{
								echo $jlikeHtml;
							}
						}
						?>
					</div>
					<!--Comment end -->
				</div>
				<!-- #tab7 comment End -->

				<!-- #tab8 comment start -->
<!--
				<div id="tab8" class="tab-pane fade">
					<?php //echo $this->loadTemplate("activity"); ?>

				</div>
-->
				<!-- #tab8 comment End -->


			</div>
			<!-- .tab_container -->
		</div>

		<!--Event information tabs - Description, activity, attendees, media End-->
	</div>
</div><!---tjWrap End-->
</div>
<input type="hidden" id="event_id" name="event_id" value="<?php echo $this->item->id;?>"/>
<?php
	$date = Factory::getDate();
	$currentDate = HTMLHelper::date($date, 'Y-m-d H:i:s');
	$startDate = HTMLHelper::date($this->item->startdate, 'Y-m-d H:i:s');
	$endDate = HTMLHelper::date($this->item->enddate, 'Y-m-d H:i:s');
	$guest = Factory::getUser()->id ? 0 : 1;
?>

<script type="text/javascript">
	var event_id = "<?php echo $this->item->id;?>";
	var currentDate ="<?php echo $currentDate;?>";
	var startDate = "<?php echo $startDate;?>";
	var endDate = "<?php echo $endDate;?>";
	var startDateUTC = "<?php echo $this->item->startdate . ' UTC';?>";
	var endDateUTC = "<?php echo $this->item->enddate . ' UTC';?>";
	var guest = "<?php echo $guest?>"
	var onlineEvent = "<?php echo $this->item->online_events;?>";
	jtSite.event.initEventDetailJs();
</script>
