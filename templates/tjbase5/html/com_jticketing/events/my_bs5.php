<?php
/**
 * @package     JTicketing
 * @subpackage  com_jticketing
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2021 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

HTMLHelper::_('behavior.keepalive');

if(JVERSION >= '3.0')
{
	HTMLHelper::_('bootstrap.tooltip');
	HTMLHelper::_('behavior.modal', 'a.modal');
}

if($this->integration != 2)//NATIVE EVENT MANAGER
{
	?>
		<div class="alert alert-info alert-help-inline">
			<?php	echo JText::_('COMJTICKETING_INTEGRATION_NATIVE_NOTICE');	?>
		</div>
	<?php

	return false;
}
else
{
}

$utilities = JT::utilities();
?>

<div class="<?php echo JTICKETING_WRAPPER_CLASS;?>">

	<div class="event-form<?php echo $this->pageclass_sfx?>">
	<?php if ($this->params->get('show_page_heading', 1)) : ?>
		<div class="page-header">
			<h1><?php echo $this->escape($this->params->get('page_heading')); ?></h1>
		</div>
	<?php endif; ?>
	</div>

	<div id="jtwrap">
		<div class="row">
			<div class="col-xs-12">
				<form method="post" name="adminForm" id="adminForm" class="form-inline">
						 <ul class="pull-right list-inline events ">
							<li class="input-group event__separation">
								<span class="pull-left events__search hide" id="searchFilterInputBox">

									<input
										type="text"
										placeholder="<?php echo JText::_('COM_JTICKETING_ENTER_EVENTS_NAME'); ?>"
										name="search"
										id="search"
										value="<?php echo htmlspecialchars($srch = ($this->lists['search'])?$this->lists['search']:''); ?>"
										class="form-control events__search--input border-top-0 border-left-0 border-right-0"
										onchange="this.form.submit();"/>

<!--
									 <button
										type="button"
										onclick="document.getElementById('search').value='';this.form.submit();"
										class="btn events__search--clear hasTooltip absolute"
										data-original-title="Clear">
										<i class="fa fa-remove"></i>
									</button>
-->
								</span>
							</li>
							<li>
							<a id="searchEventBtn"  href="javascript:void(0)" onclick="jtSite.events.toggleDiv('searchFilterInputBox');" title="<?php echo JText::_('COM_JTICKETING_SEARCH_EVENT')?>">
									<i class="fa fa-search"></i>
								</a>
							</li>
							<li class="clear-sepration px-10">
							<button
							type="reset"
							href="javascript:void(0)"
							onclick="document.getElementById('search').value='';this.form.submit();"
							class="clear-search p-0"
							title="<?php echo JTEXT::_('COM_JTICKETING_CLEAR_SEARCH')?>">
							<i class="fa fa-remove"></i>
							</button>
							</li>
						</ul>
							<div class="pull-right mr-10">
								<label for="limit" class="element-invisible">
									<?php echo JText::_('JGLOBAL_DISPLAY_NUM'); ?>
								</label>
								<?php echo $this->pagination->getLimitBox(); ?>
							</div>
							<div class="clearfix"><br/>&nbsp;</div>
							<input type="hidden" name="filter_order" value="<?php echo $this->filter_order; ?>" />
							<input type="hidden" name="filter_order_Dir" value="<?php echo $this->filter_order_Dir; ?>" />
							<input type="hidden" name="option" value="com_jticketing" />
							<input type="hidden" name="view" value="events" />
							<input type="hidden" name="controller" value="" />
							<input type="hidden" name="task" value="" />
							<input type="hidden" name="boxchecked" value="0" />
							<?php echo HTMLHelper::_( 'form.token' ); ?>

					<div class="row">
						<div class="col-xs-12">
							<?php
							if (empty($this->items)): ?>
								<div class="clearfix">&nbsp;</div>
									<div class="col-xs-12 pull-right alert alert-info"><?php echo JText::_('COM_JTICKETING_EVENTS_NO_EVENTS_FOUND');?></div>
							<?php
							else : ?>
								<div id='no-more-tables'>
									<table class="table table-striped table-bordered table-hover">
										<thead>
											<tr>
												<th>
													<?php echo HTMLHelper::_('grid.sort', 'COM_JTICKETING_EVENTS_TITLE', 'title', $this->filter_order_Dir, $this->filter_order ); ?>
												</th>

												<th class="center nowrap com_jticketing_width10">
													<?php echo HTMLHelper::_('grid.sort', 'COM_JTICKETING_EVENTS_CREATED', 'created', $this->filter_order_Dir, $this->filter_order ); ?>
												</th>

												<!--
												<th class="center hidden-xm com_jticketing_width5">
													<?php echo HTMLHelper::_('grid.sort', 'COM_JTICKETING_EVENTS_PUBLISHED', 'state', $this->filter_order_Dir, $this->filter_order ); ?>
												</th>
												-->

												<th class="com_jticketing_width15">
													<?php echo HTMLHelper::_('grid.sort', 'COM_JTICKETING_EVENTS_CATEGORY', 'category', $this->filter_order_Dir, $this->filter_order ); ?>
												</th>


												<th class="center nowrap com_jticketing_width10">
													<?php echo HTMLHelper::_('grid.sort', 'COM_JTICKETING_EVENTS_STARTDATE', 'startdate', $this->filter_order_Dir, $this->filter_order ); ?>
												</th>

												<th class="center nowrap com_jticketing_width10">
													<?php echo HTMLHelper::_('grid.sort', 'COM_JTICKETING_EVENTS_ENDDATE', 'enddate', $this->filter_order_Dir, $this->filter_order ); ?>
												</th>

												<th class="com_jticketing_width15">
													<?php echo HTMLHelper::_('grid.sort', 'COM_JTICKETING_EVENTS_LOCATION', 'location', $this->filter_order_Dir, $this->filter_order ); ?>
												</th>
												<th class="com_jticketing_width15">
													<?php echo Text::_('COM_JTICKETING_EVENTS_ATTENDEE_DETAILS'); ?>
												</th>
											</tr>
										</thead>
										<tbody>
											<?php
											$n = count((array) $this->items);
											for ($i=0; $i < $n ; $i++)
											{
												$row  = $this->items[$i];
												$link = JRoute::_('index.php?option=com_jticketing&task=eventform.edit&id=' . (int) $row->id . '&Itemid=' . $this->create_event_itemid, false);

												$event = JT::event($row->id);
												$eventDetailUrl = $event->getUrl();
												?>

												<tr>
													<td data-title="<?php echo JText::_('COM_JTICKETING_EVENTS_TITLE'); ?>">
														<a href="<?php echo $eventDetailUrl; ?>" title="<?php echo $this->escape($row->title); ?>">
															<?php echo $this->escape($row->title); ?>

														</a>
														<a href="<?php echo $link; ?>" title="<?php echo JText::_('COM_JTICKETING_EDIT_EVENT'); ?>">
															<i class="fa fa-pencil-square-o pull-right" aria-hidden="true"></i>
														</a>
													</td>

													<td class="center small nowrap hidden-xm com_jticketing_width10" data-title="<?php echo JText::_('COM_JTICKETING_EVENTS_CREATED');?>">
														<span class="badge badge-info">
															<?php echo $utilities->getFormatedDate($row->created); ?>
														</span>
													</td>

													<!--
													<td class="small center hidden-xm com_jticketing_width5">
														<a class="btn  btn-default  btn-micro active hasTooltip"
														href="javascript:void(0);"
														title="<?php echo ( $row->state ) ? JText::_('COM_JTICKETING_UNPUBLISH') : JText::_('COM_JTICKETING_PUBLISH');?>"
														onclick="document.adminForm.boxchecked.value=1; Joomla.submitbutton('
														<?php echo ( $row->state ) ? 'tests.unpublish' : 'tests.publish';?>');">
															<i class=<?php echo ( $row->state ) ? "icon-publish" : "icon-unpublish";?> > </i>
														<a/>
													</td>
													-->

													<td class="small com_jticketing_width15"  data-title="<?php echo JText::_('COM_JTICKETING_EVENTS_CATEGORY');?>">
													<?php echo ($row->category == null) ? "-" : $row->category; ?>
													</td>

													<td class="center small nowrap com_jticketing_width10" data-title="<?php echo JText::_('COM_JTICKETING_EVENTS_STARTDATE');?>">
														<?php
														echo $this->utilities->getFormatedDate($row->startdate);
														?>
													</td>

													<td class="center small nowrap com_jticketing_width10" data-title="<?php echo JText::_('COM_JTICKETING_EVENTS_ENDDATE');?>">
													<?php
														echo $this->utilities->getFormatedDate($row->enddate);
													?>
													</td>

													<td class="small com_jticketing_width15" data-title="<?php echo JText::_('COM_JTICKETING_EVENTS_LOCATION');?>">
														<?php echo $this->escape($row->location); ?>
													</td>
													<td class="small com_jticketing_width15" >
														<div class="btn-group myevents">
															<?php
															$url = "index.php?option=com_jticketing&view=attendees&filter[events]=" . $row->xref_id . "&tmpl=component";
															?>
															<a class="modal relative d-block btn" rel="{handler: 'iframe', size: {x:1000, y:400}}"
															href="<?php echo Route::_($url, false); ?>"
															class="modal_jform_"
															title="<?php echo JText::_('COM_JTICKETING_ATTENDEE_EXPORT'); ?>"
															class="btn" href="#">
																<i class="fa fa-download" ></i>
															</a>

															<?php
															if($this->params->get('signin_export'))
															{
																$signinUrl = "index.php?option=com_jticketing&view=attendees&layout=signin&filter[events]=" . $row->id . "&tmpl=component";
																?>
																<a class="modal d-block btn" rel="{handler: 'iframe', size: {x: 1000, y: 400}}"
																href="<?php echo Route::_($signinUrl, false); ?>"
																class="modal_jform_"
																title="<?php echo JText::_('COM_JTICKETING_EVENTS_ATTENDEE_SIGN_IN_SHEET'); ?>"
																class="btn" href="#">
																	<i class="fa fa-file-text"></i>
																</a>

															<?php
															}
															if($this->params->get('namecard_export'))
															{
																$namecard = "index.php?option=com_jticketing&view=attendees&layout=namecard&filter[events]=" . $row->id . "&tmpl=component";
																?>
																<a class="modal d-block btn" rel="{handler: 'iframe', size: {x: 1000, y: 400}}"
																href="<?php echo Route::_($namecard, false); ?>"
																class="modal_jform_"
																title="<?php echo JText::_('COM_JTICKETING_EVENTS_ATTENDEE_NAME_CARD_SHEET'); ?>"
																class="btn" href="#">
																	<i class="fa fa-bar-chart"></i>
																</a>
															<?php
															}
															?>
														</div>
													</td>
												</tr>
											<?php
											}
											?>
										</tbody>
									</table>
								</div>
							<?php
							endif;?>
						</div><!--col-xs-12-->
					</div><!--row-->
					<div class="row">
						<div class="pager col-xs-12">
							<?php echo $this->pagination->getPagesLinks(); ?>
						</div>
					</div>
				</form>
			</div><!--col-xs-12-->
		</div><!--row-->
	</div><!--row-->
</div>
