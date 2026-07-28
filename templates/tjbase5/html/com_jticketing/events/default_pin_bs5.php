<?php
/**
 * @version    SVN: <svn_id>
 * @package    JTicketing
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2017 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later.
 */

use Joomla\CMS\Layout\LayoutHelper;

$jticketingMainHelper = new jticketingmainhelper;
$jticketingTimeHelper = new jticketingTimeHelper;
$integration = $this->params['integration'];
$pin_width = $this->params['pin_width'];
$pin_padding = $this->params['pin_padding'];
?>

<?php
foreach ($this->items as $eventData)
{
?>
<div class="pin pin-events col-sm-4">
	<div class="thumbnail p-0">
		<div class="relative">
		<?php
			$event = JT::event($eventData->id);
			$eventDetailUrl = $event->getUrl();

			if ($integration == 4)
			{
				$imagePath = '/media/com_easysocial/avatars/event/' . $eventData->id . '/';
			}

			if ($eventData->image)
			{
				$imagePath = $eventData->image->media_l;
			}
			else
			{
				$imagePath = JRoute::_(JUri::base() . 'media/com_jticketing/images/default-event-image.png');
			}
		?>
			<a href="<?php echo $eventDetailUrl;?>" title="<?php echo $this->escape($eventData->title);?>" >
			<div class="d-block responsiveembed responsive-embed-16by9  overlay-event" style="background-image:url('<?php echo $imagePath;?>');background-size: cover;">
					<div class="pin__details pin__details--top">
						<!-- <span class="cat">
							<?php echo $eventData->category; ?>
						</span> -->

						<div class="pull-right fs-13 price-ribbon-events">
							<?php
								if (($eventData->eventPriceMaxValue == $eventData->eventPriceMinValue) AND (($eventData->eventPriceMaxValue == 0) AND ($eventData->eventPriceMinValue == 0)))
								{
								?>
									<span><?php echo strtoupper(JText::_('COM_JTICKETING_ONLY_FREE_TICKET_TYPE'));?></span>
								<?php
								}
								elseif (($eventData->eventPriceMaxValue == $eventData->eventPriceMinValue)
									AND (($eventData->eventPriceMaxValue != 0) AND ($eventData->eventPriceMinValue != 0)))
								{
								?>
									<span><?php echo $jticketingMainHelper->getFormattedPrice(($eventData->eventPriceMaxValue), $this->params['currency']);?></span>
								<?php
								}
								elseif (($eventData->eventPriceMaxValue == 1) AND ($eventData->eventPriceMinValue == -1))
								{
								?>
									<span>
										<?php echo strtoupper(JText::_('COM_JTICKETING_HOUSEFULL_TICKET_TYPE'));?>
								</span>
								<?php
								}
								else
								{
								?>
									<span>
										<?php
											echo $jticketingMainHelper->getFormattedPrice(($eventData->eventPriceMinValue), $this->params['currency']);
											echo ' - ';
											echo $jticketingMainHelper->getFormattedPrice(($eventData->eventPriceMaxValue), $this->params['currency']);
										?>
									</span>
								<?php
								}
							?>
						</div>
					</div>

					<!--<div class="pin__details pin__details--bottom">
						<div class="pin__title">
							<h4 class="pb-0">
								<?php
								$online = JUri::base() . 'media/com_jticketing/images/online.png';
								if ($eventData->online_events)
								{
								?>
									<img src="<?php echo $online; ?>"
									class="img-circle d-inline-block" alt="<?php echo JText::_('COM_JTK_FILTER_SELECT_EVENT_ONLINE')?>"
									title="<?php echo JText::sprintf('COM_JTICKETING_ONLINE_EVENT', $this->escape($eventData->title));?>">
								<?php
								}?>

									<?php echo $this->escape($eventData->title);?>
									<?php
									if ($eventData->featured == 1)
									{
									?>
										<span>
										<i class="fa fa-star pull-right" aria-hidden="true"
										title="<?php echo JText::sprintf('COM_JTICKETING_FEATURED_EVENT', $this->escape($eventData->title));?>"></i>
										</span>
									<?php
									}
									?>
							</h4>
							<small>
								<img src="<?php echo JUri::root();?>templates/tjbase5/assets/custom/images/assets/event_screen.svg"/>
								<span class="px-5 font-600">TRAINING</span>
							</small>
						</div>
					</div>-->
				</div>
			</a>
		</div>

		<div class="pin__body p-10">
		          <div class="pin__details pin__details--top">
						<div class="pin__title ">
							<h4 class="pb-0 text-truncate">
								<?php
								$online = JUri::base() . 'media/com_jticketing/images/online.png';
								if ($eventData->online_events)
								{
								?>
									<img src="<?php echo $online; ?>"
									class="img-circle d-inline-block" alt="<?php echo JText::_('COM_JTK_FILTER_SELECT_EVENT_ONLINE')?>"
									title="<?php echo JText::sprintf('COM_JTICKETING_ONLINE_EVENT', $this->escape($eventData->title));?>">
								<?php
								}?>

									<?php echo $this->escape($eventData->title);?>
									<?php
									if ($eventData->featured == 1)
									{
									?>
										<span>
										<i class="fa fa-star pull-right" aria-hidden="true"
										title="<?php echo JText::sprintf('COM_JTICKETING_FEATURED_EVENT', $this->escape($eventData->title));?>"></i>
										</span>
									<?php
									}
									?>
							</h4>
							<div class="d-flex">
							  <small>
								 <img src="<?php echo JUri::root();?>templates/tjbase5/assets/custom/images/assets/event_screen.svg"/>
								 <span class="event-type pull-left mr-10">TRAINING</span>
							  </small>
							 
							   <span class="cat">
							     <?php echo $eventData->category; ?>
						       </span>
							 </div>
						</div>
					</div>
			<div class="pin__body--event event-info font-600 pb-10 pt-10 pl-0">
					<img src="<?php echo JURI::root();?>images/assets/calender-new.png">
				<?php
					echo $jticketingTimeHelper->getFormattedDate($eventData->startdate);
				?>
				<br>
				<div class="text-muted font-400 pt-5"><img src="<?php echo JURI::root();?>images/assets/location.png">
					<?php
				if (strlen($eventData->location) > 20)
				{
					echo substr($this->escape($eventData->location), 0, 20) . '...';
				}
				else
				{
					echo $this->escape($eventData->location);
				}
				?>
				</div>
			</div>
			<div class="jtpin__caption_desc fs-11">
				<?php
				 if(strlen($eventData->long_description) >= 65)
					echo substr(strip_tags($eventData->long_description), 0, 65).'...';
				else
					echo strip_tags($eventData->long_description);
				?>
			</div>
			<div class="pin__btn-center">
				<div class="pin__body--btn mt-10">
					<?php $event = JT::event($eventData->id); ?>
					<?php echo LayoutHelper::render('event.actions', $event); ?>
				</div>
			</div>
		</div>

   </div>
</div>
<?php
$currTime = JFactory::getDate()->toSql();
}?>
