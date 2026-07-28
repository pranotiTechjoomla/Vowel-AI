<?php
/**
 * @version    SVN: <svn_id>
 * @package    JTicketing
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2017 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later.
 */

jimport('joomla.application.module.helper');

// No direct access
defined('_JEXEC') or die('Restricted access');
use Joomla\CMS\Factory;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\HTML\HTMLHelper;

// Load comman language file.
$lang = JFactory::getLanguage();
$lang->load('com_jticketing', JPATH_SITE, $lang->getTag(), true);

$document = JFactory::getDocument();
$document->addStyleSheet(JUri::root() . 'modules/mod_jticketing_event/css/jticketing_event.css');
HTMLHelper::script('templates/tjbase5/assets/custom/js/owl.carousel-2.3.4.min.js');
JLoader::import('frontendhelper', JPATH_SITE . '/components/com_jticketing/helpers');
JLoader::import('route', JPATH_SITE . '/components/com_jticketing/helpers');
$jticketingFrontendHelper = new Jticketingfrontendhelper;
$jTRouteHelper = new JTRouteHelper;
$jticketingFrontendHelper->loadjticketingAssetFiles();

$tjClass        = 'JTICKETING_WRAPPER_CLASS ';
JLoader::import('main', JPATH_SITE . '/components/com_jticketing/helpers');
$jticketingmainhelper = new jticketingmainhelper;
$allEventsItemId = $jticketingmainhelper->getItemId('index.php?option=com_jticketing&view=events&layout=default');

// @model helper object
$modJTicketingHelper = new modJTicketingHelper;
$data                = $modJTicketingHelper->getData($params);

if (empty($data))
{
	return false;
}

$pin_width           = $params->get('mod_pin_width', '230', 'INT');
$pin_padding         = $params->get('mod_pin_padding', '10', 'INT');
$arraycnt            = count($data);
$eventCount          = $arraycnt != 0 ? "(" . sprintf("%02d", $arraycnt) . ")" : "";
$module->title       =  $module->title . $eventCount;
$jticketingTimeHelper = new jticketingTimeHelper;

$document->addScriptDeclaration('eventCount = parseInt("' . count($data) . '");');

//  if (count($data) > 3 || (Factory::getApplication()->client->mobile && count($data) > 1))
//  {
	$owl = 'id="carousel-container-event" class="owl-pins-carousel owl-carousel owl-theme owlSlider-' . $module->id . '"';
//  }
//  else
//  {
//  	$owl = 'class="tjlms-event-pin row d-flex flex-wrap align-items-center"';
//  }


if ($moduleTitle == 0)
{
	//echo $module->title; ?>
	<span> <?php //echo "( " . $arraycnt . " )"; ?></span>
	<?php }
?>

<div id="jtwrap" class="<?php echo $tjClass.$params->get('moduleclass_sfx'); ?> tjBs3" >
	<div class="tjlms-slider">
	<div <?php echo $owl; ?>>
	<?php
	if ($arraycnt <= 0)
	{?>
		<div class="alert alert-warning">
			<?php echo JText::_('MOD_JTICKETING_EVENT_NO_DATA_FOUND');?>
		</div>
	<?php
	}
	else
	{
		foreach ($data as $modEventData)
		{
		?>
		<div class="pin">
			<div class="thumbnail p-0">
				<div class="relative">
					<?php
					$eventLink = JUri::root() . substr(
					JRoute::_('index.php?option=com_jticketing&view=event&id=' . $modEventData['event']->id . '&Itemid=' . $allEventsItemId),
					strlen(JUri::base(true)) + 1
					);
					?>
					<div>
						<?php
						if(!empty($modEventData['image']))
						{
							$imagePath = $modEventData['image'];
						}
						else
						{
							$imagePath = JRoute::_(JUri::base() . 'media/com_jticketing/images/default-event-image.png');
						}
						?>

						<a href="<?php echo $eventLink;?>" title="<?php echo $modEventData['event']->title;?>" >
							<div class="d-block bg-center bg-cover bg-repn responsiveembed responsive-embed-16by9 pin__image overlay-event" style="background-image:url('<?php echo $imagePath;?>');">
								<div class="pin__details pin__details--bottom">
									

									<div class="pull-right fs-13 price-ribbon-events">
										<?php
										if (($modEventData['event_max_ticket'] == $modEventData['event_min_ticket']) AND (($modEventData['event_max_ticket'] == 0) AND ($modEventData['event_min_ticket'] == 0)))
										{
										?>
											<span><?php echo strtoupper(JText::_('MOD_JTICKETING_ONLY_FREE_TICKET_TYPE'));?></span>
										<?php
										}
										elseif (($modEventData['event_max_ticket'] == $modEventData['event_min_ticket']) AND  (($modEventData['event_max_ticket'] != 0) AND ($modEventData['event_min_ticket'] != 0)))
										{
										?>
											<span><?php echo $jticketingmainhelper->getFormattedPrice(($modEventData['event_max_ticket']), $com_params->get('currency'));?></span>
										<?php
										}
										else
										{
										?>
											<span>
												<?php
													echo $jticketingmainhelper->getFormattedPrice(($modEventData['event_min_ticket']), $com_params->get('currency'));
													echo ' - ';
													echo $jticketingmainhelper->getFormattedPrice(($modEventData['event_max_ticket']), $com_params->get('currency'));
												?>
											</span>
										<?php
										}
										?>
									</div>
								</div>

								<div class="pin__details pin__details--bottom">
									
								</div>
							</div>
						</a>
					</div>
				</div>

				<div class="pin__body p-10">
				<div class="pin__title">
										<h4 class="pb-0">
											<?php
											$online = JUri::base() . 'media/com_jticketing/images/online.png';

											if ($modEventData['event']->online_events)
											{?>
												<img src="<?php echo $online; ?>"
												class="img-circle" alt="<?php echo JText::_('MOD_JTICKETING_EVENT_ONLINE')?>"
												title="<?php echo JText::sprintf('MOD_JTICKETING_ONLINE_EVENT', $modEventData['event']->title);?>">
											<?php
											}
											?>

											<?php
											if (strlen($modEventData['event']->title) > 20)
											{
												echo substr($modEventData['event']->title, 0, 20) . '...';
											}
											else
											{
												 echo $modEventData['event']->title;
											}

											if ($modEventData['event']->featured == 1)
											{
											?>
												<span>
													<i class="fa fa-star pull-right" aria-hidden="true" title="<?php echo JText::sprintf('MOD_JTICKETING_FEATURED_EVENT', $modEventData['event']->title);?>"></i>
												</span>
											<?php
											}
											?>

										</h4>
					                
										<small>
											<!--<img src="<?php echo JUri::root();?>templates/tjbase5/assets/custom/images/assets/event_screen.svg"/>-->
											<span class="event-type pull-left mr-10">TRAINING</span>
											
										</small>
					                   <span class="cat"><?php
									echo $modEventData['event']->path;
									 ?></span>
					                   
									</div>
					<div class="pin__body--event event-info font-600 pb-10 pt-50 pl-0">
						<img src="<?php echo JURI::root();?>images/assets/calender-new.png">
						<?php
							echo $jticketingTimeHelper->getFormattedDate($modEventData['event']->startdate);
						?>
						<br>
						<div class="text-muted font-400 my-2"><img src="<?php echo JURI::root();?>images/assets/location.png">
						
							<?php $location =  $modEventData['event']->location ? $modEventData['event']->location : $modEventData['location'];
							echo substr($location, 0, 30) . '...';
							?>
						</div>
					</div>
					
					<div class="jtpin__caption_desc small">
						<?php
						 if(strlen($modEventData['event']->long_description) >= 65)
							 echo substr(strip_tags($modEventData['event']->long_description), 0, 65).'...';
						else
							echo strip_tags($modEventData['event']->long_description);
						?>
					</div>
					<div class="pin__btn-center">
						<div class="pin__body--btn mt-10">
						<?php
							$basePath = JPATH_SITE . '/templates/tjbase5/html/layouts/com_jticketing/event/';
							$event = JT::event($modEventData['event']->id); ?>
						<?php echo LayoutHelper::render('actions', $event, $basePath); ?>
						</div>
					</div>
				</div>

			</div>
		</div>
			<?php
		}
	}
	?>
	</div>
	</div>
	</div>
</div>
<style>
	@media (min-width: 480px){
		#mod_jticketing_container<?php echo $module->id;?> .jticketing_pin_item { width: <?php echo $pin_width . 'px'; ?> !important; }
	}
</style>
<script>
jQuery('.owlSlider-<?php echo $module->id; ?>').owlCarousel({
    loop:false,
	margin:30,
	nav:true,
	dots:true,
	lazyLoad:true,
	autoplay: false,
	autoplayTimeout: 4000,
	autoplayHoverPause: true,
	responsiveClass: true,
    responsive:{
        0:{
            items:1
        },
		600:{
            items:2
        },
        1000:{
            items:3
        }
    }
});
jQuery( ".owl-prev").html('<i class="fa fa-angle-left fs-26" aria-hidden="true"></i>');
jQuery( ".owl-next").html('<i class="fa fa-angle-right fs-26" aria-hidden="true"></i>');
</script>


