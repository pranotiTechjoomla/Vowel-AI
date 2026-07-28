<?php
/**
 * @version    SVN: <svn_id>
 * @package    Com_Jticekting
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2018 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later.
 */
// No direct access to this file
defined('_JEXEC') or die('Restricted access');
use Joomla\CMS\HTML\HTMLHelper;

HTMLHelper::_('bootstrap.tooltip');
HTMLHelper::_('bootstrap.renderModal', 'a.tjmodal');
HTMLHelper::_('behavior.multiselect');
//JHtml::_('formbehavior.chosen', 'select');

$listOrder  = $this->escape($this->state->get('list.ordering'));
$listDirn   = $this->escape($this->state->get('list.direction'));
?>
<div id="jtwrap">
	<!-- <h1 class="componentheading"><?php	echo JText::_('MY_TICKET');?></h1> -->
	<form action="<?php echo JRoute::_('index.php?option=com_jticketing&view=mytickets'); ?>" method="post" name="adminForm" id="adminForm" class="jtFilters">

		<div class="tj-searchtool-fliter">
			<div class="custom-form-style">
			<?php
				echo JLayoutHelper::render('joomla.searchtools.default', array('view' => $this)); ?>
			</div>
		</div>
		<?php
		if (empty($this->items))
		{?>
			<div class="col-xs-12 pull-right alert alert-info jtleft">
				<?php echo JText::_('COM_JTICKETING_NO_TICKETS_FOUND'); ?>
			</div>
		<?php
		}
		else
		{ ?>
			<div class="jticketing-tbl table-responsive" id="no-more-tables">
				<table class="table table-striped left_table" id="usersList">
					<thead>
						<tr>
							<th width="1%" class="hidden-phone">
							<input type="checkbox" name="checkall-toggle" value="" title="<?php echo JText::_('JGLOBAL_CHECK_ALL'); ?>" onclick="Joomla.checkAll(this)" />
							</th>
							<th class='left'>
								<?php echo JHtml::_('grid.sort',  'TICKET_ID', 'attendee.id', $listDirn, $listOrder); ?>
							</th>
							<th class='left'>
								<?php echo  JHtml::_('grid.sort', 'EVENT_NAME', 'events.title', $listDirn, $listOrder); ?>
							</th>
							<th class='left'>
								<?php echo JText::_('EVENTDATE'); ?>
							</th>
							<th class='left'>
								<?php echo JText::_('TICKET_RATE'); ?>
							</th>
							<th class='left'>
								<?php echo JText::_('TOTAL_AMOUNT_BUY'); ?>
							</th>
							<th align="left">
								<?php echo  JText::_('PREVIEW_TICKET'); ?>
							</th>
						</tr>
					</thead>
				<tbody>
					<?php
					$j = 0;

					foreach ($this->items as $i => $item) :
						$order = JT::order()->loadByOrderId($item->order_id);
						$event = JT::event($item->event_id);
						$ordering   = ($listOrder == 'b.ordering');
						$datetoshow = '';
						$timezonestring = $this->jticketingmainhelper->getTimezoneString($item->event_id);
						$event = JT::event($item->event_id);

						if ($timezonestring['startdate'] == $timezonestring['enddate'])
						{
							$datetoshow = $timezonestring['startdate'];
						}
						else
						{
							$datetoshow = JText::_('COM_JTICKETING_FROM') . $timezonestring['startdate'] . JText::_('COM_JTICKETING_TO') . $timezonestring['enddate'];
						}

						if (!empty($timezonestring['eventshowtimezone']))
						{
							$datetoshow .= '<br/>' . $timezonestring['eventshowtimezone'];
						}
						else
						{
						}

						?>
						<tr class="row<?php echo $i % 2; ?>" >
							<td class="center hidden-phone">
								<?php echo JHtml::_('grid.id', $i, $item->id); ?>
							</td>
							<?php
							if (isset($this->items[0]->state)):
							?>
							<td class="center">
								<?php echo JHtml::_('jgrid.published', $item->state, $i, 'enrollments.', $canChange, 'cb'); ?>
							</td>
							<?php
							endif; ?>
							<td data-title="<?php echo JText::_('TICKET_ID');?>">
								<?php echo htmlspecialchars($item->ticket_id); ?>
							</td>
							<td data-title="<?php echo JText::_('EVENT_NAME');?>">
								<a href="<?php	echo $event->getUrl();?>">
							<?php echo htmlspecialchars($item->title);?></a>
							</td>
							<td align="left" data-title="<?php echo JText::_('EVENTDATE');?>"> <?php echo $datetoshow;?></td>
							<td align="center" data-title="<?php echo JText::_('TICKET_RATE');?>">
								<?php echo $order->getAmount(true); ?>
							</td>
							<td align="center" data-title="<?php echo JText::_('TOTAL_AMOUNT_BUY');?>">
								<?php
									echo $this->utilities->getFormattedPrice($item->totalamount);
									?>
							</td>

							<td data-title="<?php echo JText::_('PREVIEW_TICKET');?>">
							<?php if ($item->status == 'A') :

									$link = ('index.php?option=com_jticketing&view=mytickets&tmpl=component&layout=ticketprint&attendee_id='.$item->id.'&Itemid='.$this->Itemid);

									$link = $this->JTRouteHelper->JTRoute($link); ?>

								<a rel="{handler: 'iframe', size: {x: 700, y: 400}}" href="<?php echo $link;?>" class="modal relative d-block">
								<span class="editlinktip hasTip" title="<?php echo JText::_('PREVIEW_DES');?>" >
								<?php        echo JText::_('PREVIEW');?></span>
								</a>
							<?php else: echo '-'; ?>
							<?php endif; ?>
							</td>

							<input type="hidden" id="eid_<?php echo $i ?>" name="eid" value="<?php echo $item->event_id; ?>" />
						</tr>
						<?php $j++;
					endforeach;
					?>
				</tbody>
			</table>

			<div class="row">
				<div class="pager col-xs-12">
					<?php    $class_pagination = 'pagination';?>
					<div class="<?php	echo $class_pagination;?> com_jticketing_align_center">
						<?php echo $this->pagination->getPagesLinks(); ?>
					</div>
				</div>
				<!-- col-lg-12 col-md-12 col-sm-12 col-xs-12-->
			</div>
		</div><!--j-main-container ENDS-->
		<?php
		}?>
		<input type="hidden" name="task" id="task" value="" />
		<input type="hidden" name="boxchecked" value="0" />
		<input type="hidden" name="filter_order" value="<?php echo $listOrder; ?>" />
		<input type="hidden" name="filter_order_Dir" value="<?php echo $listDirn; ?>" />
		<input type="hidden" name="controller" id="controller" value="mytickets" />
		<input type="hidden" name="Itemid" value="<?php	echo $this->Itemid;?>" />
		<?php echo JHtml::_('form.token'); ?>
	</form>
</div>