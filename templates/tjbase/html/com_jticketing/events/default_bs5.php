<?php
/**
 * @package    JTicketing
 * @author     TechJoomla <extensions@techjoomla.com>
 * @website    http://techjoomla.com*
 * @copyright  Copyright (C) 2005 - 2017 Open Source Matters, Inc. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;

//HTMLHelper::_('formbehavior.chosen', 'select');
HTMLHelper::_('bootstrap.tooltip');
HTMLHelper::_('jquery.token');

require_once JPATH_ADMINISTRATOR . '/components/com_jticketing/helpers/jticketing.php';
$canDo = JticketingHelper::getActions();
$showFilter = $this->params->get('show_filters', 'both', 'string');

// Import helper for declaring language constant
JLoader::import('Jticketingmainhelper', JUri::root() . 'components/com_jticketing/helpers/main.php');

// Call helper function
JticketingCommonHelper::getLanguageConstant();

// Native Event Manager
if ($this->integration != 2 and $this->integration != 4)
{
    ?>
	<div class="alert alert-info alert-help-inline">
		<?php	echo Text::_('COMJTICKETING_INTEGRATION_NATIVE_NOTICE');?>
	</div>
	<?php
	return false;
}

echo '<div id="fb-root"></div>';
$fblike_tweet = Uri::root() . 'media/com_jticketing/js/fblike.js';
echo "<script type='text/javascript' src='" . $fblike_tweet . "'></script>";

$document = Factory::getDocument();
$document->addScript(Uri::root(true) . '/media/com_jticketing/vendors/js/moment.min.js');
$document->addscript(Uri::root(true) . '/media/com_jticketing/vendors/js/daterangepicker.min.js');
$document->addStyleSheet(Uri::root(true) . '/media/com_jticketing/vendors/css/daterangepicker.min.css');
?>

<div  id="jtwrap" class="tjBs3">
	<?php if ($this->params->get('show_page_heading', 1)) : ?>
		<div>
			<h1><strong><?php echo $this->PageTitle;?></strong></h1>
		</div>
	<?php endif; ?>
	<div class="custom-form-elements custom-form-style mt-30">
	<form action="" method="post" name="adminForm" id="adminForm" class="row">
		<?php
			if ($this->params->get('show_search_filter'))
			{ ?> 
			<div class="col-xs-10 col-sm-3 col-md-2 searchinputBox mb-10 pr-5">
				<span class="pull-left col-10" id="searchFilterInputBox">
					<input
						type="text"
						placeholder="<?php echo Text::_('COM_JTICKETING_ENTER_EVENTS_NAME');?>"
						name="search"
						id="search"
						value="<?php echo htmlspecialchars($srch = ($this->lists['search'])?$this->lists['search']:''); ?>"
						class="form-control events__search--input bg-faded col-10"
						onchange="this.form.submit();"/>
						<div class="events__search--buttons">
							<!--<button
								type="reset"
								href="javascript:void(0)"
								onclick="document.getElementById('search').value='';this.form.submit();"
								class="btn btn-primary btn-transparent p-0"
								title="<?php echo Text::_('COM_JTICKETING_CLEAR_SEARCH')?>">
								<i class="fa fa-remove"></i>
							</button>-->
							<a id="searchEventBtn" class="btn-search btn btn-primary btn-transparent hidden-xs" onclick="this.form.submit();" title="<?php echo Text::_('COM_JTICKETING_SEARCH_EVENT')?>">
								<i class="fa fa-search"></i>
							</a>

						</div>
				</span>
			</div>




			<div class="col-xs-2 col-md-2 d-block d-sm-none pl-0 pr-0 pt-5">
				<a class="" href="javascript:void(0)" onclick="jtSite.events.displayMobileFilter();" title="<?php echo Text::_('COM_JTICKETING_FILTER_EVENT')?>">
					<i class="fa fa-filter p-5" aria-hidden="true"></i>
				</a>
				<button type="button" class="btn btn-transparent p-0" onclick="jQuery('.form-control').val(''); this.form.submit();">
						<i class="fa fa-close p-5" aria-hidden="true"></i>
				</button>	
			</div>

			<?php 
			} ?>

			<div class="hidden-xs col-md-8" id="mobileFilter">
			<div class="row">
			<?php
			if ($showFilter === 'both' || $showFilter === 'basic' || $showFilter === 'advanced')
    		{
				?>
				<?php
				// Location
				if ($this->params->get('show_location_filter', 'basic', 'string') == 'basic')
    			{
    				?>
    				<div class="col-xs-12 col-sm-3 col-md-3 mb-10">
    				<?php
    					require_once JPATH_SITE . '/components/com_jticketing/models/events.php';
    
    					$jticketingModelEvents = new JticketingModelEvents;
    					$location = $jticketingModelEvents->getLocation();
    					echo HTMLHelper::_('select.genericlist', $location, "filter_location", 'class="form-control" size="1"
    						onchange="this.form.submit();"
    						name="filter_location"', "value", "text",
    						$this->lists['filter_location']
    					);
    				?>
    				</div>
    				<?php
				}
				// Date
    			if ($this->params->get('show_date_filter', 'basic', 'string') == 'basic')
    			{
    				// In case of a custom date is selected format the Date as startDate - endDate
    				$pickDate = explode("-", $this->lists['filter_day']);

    				if (count((array) $pickDate) === 2)
    				{
    					$pickFormatDate = JHtml::date($pickDate [0], 'M d') . ' - ' . $endDate   = JHtml::date($pickDate[1], 'M d');

    					foreach ($this->days_options as $each)
    					{
    						if ($each->value === 'custom_date')
    						{
    							$each->text = $pickFormatDate;
    							$each->value = $this->lists['filter_day'];
    						}
    					}
    				}
    				?>
    				<div class="col-xs-12 col-sm-3 col-md-3 mb-10">
						<?php
							echo HTMLHelper::_('select.genericlist', $this->days_options, "filter_day", 'size="1" onchange="jtSite.events.calendarSubmit(this.value, this);"
								class="form-control calendar" name="filter_day"', "value", "text", $this->lists['filter_day']
							);
						?>
						
						<?php if (count((array) $pickDate) === 2)
						{ ?>
							<button type="button" class="btn btn-transparent btn-clear" onclick="jtSite.events.resetCalendar(this);">
								<i class="fa fa-times" aria-hidden="true"></i>
							</button>
						<?php
						} ?>
					
					</div>
				<?php
				}
				// Creator
    			if ($this->params->get('show_creator_filter', 'basic', 'string') === 'basic')
    			{ ?>
    				<div class="tj-filterhrizontal col-xs-12 col-sm-3 col-md-3 mb-10">
    					<?php
    					echo HTMLHelper::_('select.genericlist', $this->creator, "filter_creator", ' size="1"
    						onchange="this.form.submit();" class="form-control" name="filter_creator"', "value",
    						"text", $this->lists['filter_creator']
    					);?>
    				</div>
    			<?php
				}
				// Price
    			if ($this->params->get('show_price_filter') == 'basic')
    			{
    				?>
    				<div class="col-xs-12 col-sm-3 col-md-3 mb-10">
    					<select name="filter_price" id="filter_price" onchange="this.form.submit();" class="form-control">
    						<?php echo HTMLHelper::_('select.options', $this->filterPrice, 'value', 'text', $this->state->get('filter.price')); ?>
    					</select>
    				</div>
    				<?php
				} 
				// Category
    			if ($this->params->get('show_category_filter') == 'basic')
    			{
    				?>
    				<div class="col-xs-12 col-sm-3 col-md-3 mb-10">
    					<select name="filter_events_cat" id="filter_events_cat" onchange="this.form.submit();" class="form-control">
    						<?php echo HTMLHelper::_('select.options', $this->cat_options, 'value', 'text', $this->lists['filter_events_cat']); ?>
    					</select>
    				</div>
    				<?php
    			}
				// Tags
    			if ($this->params->get('show_tags_filter') == 'basic')
    			{
    				?>
    				<div class="col-xs-12 col-sm-3 col-md-3 mb-10">
    					<select name="filter_tags" id="filter_tags" onchange="this.form.submit();" class="form-control">
    						<option value=""><?php echo Text::_('JOPTION_SELECT_TAG'); ?></option>
    						<?php echo HTMLHelper::_('select.options', HTMLHelper::_('tag.options', true, true), 'value', 'text', $this->state->get('filter.tags')); ?>
    					</select>
    				</div>
    				<?php
    			} ?>
				<?php
				// Event
    			if ($this->params->get('show_event_filter') === 'basic' && $this->onlineEventsEnabled)
    			{
    				?>
					<div class="tj-filterhrizontal pull-left col-xs-12 col-sm-3 col-md-3 eventFilter__ht mb-10">
					<?php echo HTMLHelper::_('select.genericlist', $this->eventTypes, "online_events", 'class="form-control" size="1" onchange="this.form.submit();"
						name="online_events"', "value", "text", $this->lists['online_events']
						);
						?>
					</div>
					<?php	
    			}
    			?>
			<?php
    		}
			?>
			</div>
			</div>
			
			<ul class="col-md-2 pull-right list-unstyled events d-flex align-items-center events__options">
			<?php
				if ($canDo->get("core.create")): ?>
					<li class="events__create event__separation d-none d-xs-block">
					<?php
						$launch_event_url = Route::_('index.php?option=com_jticketing&view=eventform&Itemid=' . $this->create_event_itemid, false);
						?>
						<a href="<?php echo $launch_event_url;?>" title="<?php echo Text::_('COM_JTICKETING_EVENTS_CREATE_NEW_EVENT')?>">
							<i class="fa fa-paper-plane" aria-hidden="true"></i>
							<span class=""><?php echo Text::_('COM_JTICKETING_EVENTS_CREATE_EVENT');?></span>
						</a>
					</li>
				<?php
				endif;
				?>
				<?php
					if ($this->params->get('show_sorting_options'))
					{
					?>
					<li class="events__sort event__separation filter-order hidden-xs" id="sort-by">
						<a href="javascript:void(0)" onclick="jtSite.events.sortBy()" title="<?php echo Text::_('COM_JTICKETING_SORT_EVENTS')?>">
							<i class="fa fa-sort"></i>
						</a>

					</li>
					<li class="sort-result event__separation hide">
						<?php
							echo HTMLHelper::_('select.genericlist', $this->ordering_options, "filter_order", 'size="1" onchange="this.form.submit();" class="form-control" name="filter_order"',"value", "text", $this->lists['filter_order']
							);
						?>
					</li>
				<?php
					}
				?>
				<?php if ($showFilter === 'advanced' || $showFilter === 'both') : ?>
					<li class="hidden-xs">
						<a class="" id="displayFilter" href="javascript:void(0)" onclick="jtSite.events.toggleDiv('displayFilterText');" title="<?php echo Text::_('COM_JTICKETING_FILTER_EVENT')?>">
							<i class="fa fa-filter" aria-hidden="true"></i>
						</a>
					</li>
				<?php endif;?>

				<li class="">
					<button type="button" class="btn btn-primary height-auto hidden-xs" onclick="jQuery('.form-control').val(''); this.form.submit();">
						<i class="fa fa-close" aria-hidden="true"></i>
					</button>
				</li>
				<li class="hidden-xs">
					<?php echo $this->pagination->getLimitBox(); ?>
				</li>
			</ul>
			
			<div class="clearfix"></div>
			
			<div class="events__filter hide" id="displayFilterText">
				<div class="row">
					<div class="col-xs-12">
					<?php
						echo $this->loadTemplate("filters");
					?>
					</div>
				</div>
			</div>
			<input type="hidden" name="option" value="com_jticketing" />
			<input type="hidden" name="view" value="events" />
			<input type="hidden" name="layout" value="default" />
		</form>
		</div>
		<?php
		if (empty($this->items))
		{
			?>
			<div class="row">
				<div class="col-xs-12">
					<div class="well">
					    <strong><?php echo Text::_('COM_JT_NOT_FOUND_EVENT');?></strong>
					    <?php
						if ($canDo->get("core.create")): ?>
						    <p>
						        <a href="<?php echo $launch_event_url;?>" title="<?php echo Text::_('COM_JTICKETING_EVENTS_CREATE_NEW_EVENT')?>">
									<i class="fa fa-paper-plane-o" aria-hidden="true"></i>
									<span class="hidden-xs"><?php echo Text::_('COM_JTICKETING_EVENTS_CREATE_EVENT');?></span>
								</a>
						    </p>
						<?php
						endif;
						?>
					</div>
				</div>
			</div>
			<?php
		}
		else
		{
			?>
			<div class="jt-pin-container row d-flex my-30" style="flex-wrap: wrap;">
				<?php echo $this->loadTemplate("pin");?>
			</div>
			<div class="pager pull-right">
				<?php echo $this->pagination->getPagesLinks(); ?>
			</div>
			<?php
		}
		?>
</div>
<script>
	jtSite.events.init();
</script>
<style>
	.form-control{
		appearance: auto;
	}
	</style>