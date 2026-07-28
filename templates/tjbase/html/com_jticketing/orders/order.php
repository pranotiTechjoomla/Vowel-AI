<?php
/**
 * @package     JTicketing
 * @subpackage  com_jticketing
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die( ';)' );

use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\Registry\Registry;

/* If user is on payment layout and log out at that time undefined order is found
 in such condition send to home page or provide error msg
 */

/** @var $this JticketingVieworders */

$rootUrl  	= Uri::root();
$freeticket	= '';
$target = "target='_blank'";

if (!empty($this->event))
{
	$freeticket = Text::_('ETICKET_PRINT_DETAILS_FREE');
	$freeticket = str_replace('[EVENTNAME]', $this->event->getTitle(), $freeticket);
	$freeticket = str_replace('[EMAIL]', isset($this->useInfo->user_email) ? $this->useInfo->user_email : '', $freeticket);
	
	$this->company_name    	= $this->jticketingparams->get('company_name', '');
	$this->company_address 	= $this->jticketingparams->get('company_address', '');
	$this->company_vat_no  	= $this->jticketingparams->get('company_vat_no', '');
}
?>

<?php 
	$eventStartDate = HTMLHelper::_('date', $this->event->startdate, 'M d, h:m A');
?>

<div class="container order-invoice xs-p-0 px-0">
<!--
	<div class="panel panel-default mt-30">
-->
	<div class="panel panel-default mt-30 col-xs-12 col-sm-8" style="margin: 0 auto; float: unset;">
		<h4 class="overflow-hidden p-10">
			<input type="button" class="btn-w-50 btn btn-primary no-print pull-right" onclick="jtSite.orders.printDiv()"
				value="<?php echo Text::_('COM_JTICKEING_PRINT');?>">
				<?php if ($this->tmpl !== 'component')
				{
					$target = ''; ?>
					<a class="btn-w-50 btn btn-default btn-primary no-print" href="<?php echo $this->event->getUrl(); ?>">
				<?php echo Text::_('COM_JTICKETING_BACK_EVENT'); ?></a>
			<?php } ?>
		</h4>
		<div class="panel-body">
			<div id="printDiv">
				<div class="row">
					<div class="col-xs-12">
						<div class="invoice-title">
							<?php
								if (!empty($this->useInfo))
								{
									?>
<!--
							<div class="overflow-hidden mb-15 border-bottom">
								<h2 class="pull-left mt-0"><?php echo Text::_('JT_ORDERS_REPORT'); ?></h2>
								<h5 class="pull-right mt-10"><strong> 
								<?php echo Text::_('COM_JTICKETING_ORDER_ID') , ':'; ?> 
								<?php echo $this->orderinfo->order_id; ?>
								</strong></h5>
							</div>
-->
							
							
							
							<?php
								if ($this->orderinfo->getAmount(false) <= 0)
								{
									echo $freeticket;
								}
								elseif ($this->orderinfo->getStatus() == COM_JTICKETING_CONSTANT_ORDER_STATUS_PENDING)
								{
									//echo Text::sprintf('ETICKET_PRINT_DETAILS', $this->useInfo->user_email);
								}
								}?>
<!--
							<h3 class="text-center"><?php echo $this->event->getTitle(); ?></h3>
-->
						</div>
						<div class="row mt-15">
							<div class="col-xs-12 col-sm-7 bill-to-details">
								<address class="mb-10">
									<strong class="txt-upper"><h3 class="mt-0 pb-5"><?php echo Text::_('COM_JTICKETING_BILLED_TO'); ?></strong></h3>
									<?php
										if (!empty($this->useInfo))
										{
											if (!empty($this->useInfo->firstname))
											{
												$this->useInfo->firstname 	= $this->escape($this->useInfo->firstname);
												$this->useInfo->lastname  	= $this->escape($this->useInfo->lastname);
												echo '<h6><strong class="font-700 txt-upper mt-10">' . Text::_('COM_JTICKETING_BILLED_TO_NAME') . ' </strong></h6><span class=""> ' . $this->escape($this->useInfo->firstname) . '  ' . $this->escape($this->useInfo->lastname) . '</span>' ;
											}
											
											if (!empty($this->useInfo->city))
											{
												$this->useInfo->address = !empty($this->useInfo->address) ? $this->useInfo->address : '';
												$this->useInfo->address = $this->escape($this->useInfo->address);
												$this->useInfo->city    = $this->escape($this->useInfo->city);
												echo '<h6><strong class="font-700 txt-upper mt-10">' . Text::_('COM_JTICKETING_BILLED_TO_ADDRESS') . ' </strong></h6><span class=""> ' . $this->useInfo->address . ' ' . $this->useInfo->city. '</span>' ;
											}

											if (!empty($this->useInfo->zipcode))
											{
												echo $this->escape($this->useInfo->zipcode);

												if (!empty($this->useInfo->state_code))
												{
													echo ", " . $this->TjGeoHelper->getRegionNameFromId($this->useInfo->state_code);
												}

												if (!empty($this->useInfo->country_code))
												{
													echo ", " . $this->TjGeoHelper->getCountryNameFromId($this->useInfo->country_code);
												}
											}

											echo '<span>' . (isset($this->useInfo->phone) ? $this->useInfo->phone : '') . '</span>' ;

											//echo '<span>' . (isset($this->useInfo->user_email) ? $this->escape($this->useInfo->user_email) : '') . '</span>' ;
											
											// '<br><strong class="font-700 txt-upper mt-10">' . Text::_('COM_JTICKETING_BILLED_TO_BRN') . ' </strong><span class=""> ' . $this->useInfo->address . ' ' . $this->useInfo->city. '</span>' ;

											
										}
										?>
								</address>
							</div>
							<div class="col-xs-12 col-sm-5 bill-to-details">
								<address>
									<h6>
									<strong class="txt-upper mt-10">
										<?php echo Text::_('COM_JTICKETING_BILLED_TO_REF_NO');?>
										<?php echo $this->orderinfo->order_id; ?>
									</strong>
									</h6>
									
									<?php
									if ($this->jticketingparams->get('display_vendor_details'))
									{
										$vendor = $this->event->getVendorDetails();
										echo $vendor->vendor_title . ', ' . $vendor->vendor_description;
									}
									else
									{
										//echo '<h6><strong class="font-700 txt-upper mt-10">Address </strong></h6>';
										echo $this->escape(isset($this->company_name) ? $this->company_name : '') . '<br/>';
										echo $this->escape(isset($this->company_address) ? $this->company_address : '') . '<br/>';
										echo $this->escape(isset($this->company_vat_no) ? $this->company_vat_no : '');
									}
									?>
								</address>
							</div>
						</div>
						<div class="row">
							<div class="col-xs-7 pull-left">
								<h6>
									<strong>
									<?php echo Text::_('COM_JTICKETING_BILLED_TO_BRN'); ?>
									<?php
                                      echo '<span>' . (isset($this->useInfo->vat_number) ? $this->escape($this->useInfo->vat_number) : '') . '</span>' ;
                                      //echo $this->escape(isset($this->company_vat_no) ? $this->company_vat_no : ''); 
									?>
									</strong>
								</h6>

<!--
								<h5><strong><?php echo Text::_('COM_JTICKETING_ORDER_PAYMENT_STATUS'); ?></strong></h5>
-->
								<?php //echo $this->payment_statuses[$this->orderinfo->getStatus()]; ?><br>

							</div>
							<div class="col-xs-5">
								<h6>
								<strong class="txt-upper">
									<?php echo Text::_('COM_JTICKETING_ORDER_DATE');?>
									<?php //echo $this->utilities->getFormatedDate($this->orderinfo->cdate);
										echo JHTML::_('date', $this->orderinfo->cdate, 'd/m/Y', true);
									?>
								</strong>
								<h6>
							</div>
						</div>
					</div>
				</div>
				<?php
				$ExclusiveFee = (!$this->jticketingparams->get('admin_fee_mode') && $this->jticketingparams->get('admin_fee_level') != 'order');
				$exclusiveOrderFee = (!$this->jticketingparams->get("admin_fee_mode") && $this->jticketingparams->get('admin_fee_level') == 'order');
				?>
				<div class="row">
					<div class="col-md-12 p-0">
						<div class="panel panel-default mb-0">
<!--
							<div class="panel-heading">
								<h3 class="panel-title"><strong><?php echo Text::_('COM_JTICKETING_TICKET_INFO'); ?></strong></h3>
							</div>
-->
							<div class="panel-body">
								<div class="table-responsive">
									<table class="table table-bordered table-striped table-condensed">
										<thead>
											<tr>
												<td><strong><?php echo Text::_('COM_JTICKETING_NO'); ?></strong></td>
												<td class="text-left"><strong><?php echo  Text::_('COM_JTICKETING_PRODUCT_NAM'); ?></strong></td>
<!--
												<td class="text-left"><strong><?php echo Text::_('COM_JTICKETING_PRODUCT_QTY'); ?></strong></td>
-->
												<td class="text-left"><strong><?php echo Text::_('COM_JTICKETING_PRODUCT_DATE'); ?></strong></td>
												<td class="text-left"><strong><?php echo Text::_('COM_JTICKETING_PRODUCT_TPRICE'); ?></strong></td>
												<?php

												$emptyTableaHead = '</td><td class="no-line"></td><td class="no-line"></td><td class="no-line"></td>';

												if ($ExclusiveFee)
													{
														$emptyTableaHead = '<td class="no-line"></td><td class="no-line"></td><td class="no-line"></td><td class="no-line"></td>';
														?>
												<td class="text-left"><strong><?php echo Text::_('COM_JTICKETING_PRODUCT_FEE'); ?></strong></td>
												<?php }?>
												<td class="text-left"><strong><?php echo Text::_('COM_JTICKETING_PRODUCT_TPRICE'); ?></strong></td>
											</tr>
										</thead>
										<tbody>
											<?php
												$i = 1;

												foreach ($this->ticketTypes as $type)
												{
													$item = $this->orderinfo->getItemsByType($type->id);

													if (!isset($type->price))
													{
														$type->price = 0;
													}
													?>
											<tr>
												<td><?php echo $i++;?></td>
												<td class="text-left">
                                                  <?php echo $this->event->getTitle(); ?>
                                                  <?php //echo $this->escape($type->title);?>
                                                  </td>
<!--
												<td class="text-left"><?php echo $item->count;?></td>
-->
												<td class="text-left">
													<?php //echo $eventStartDate;
														echo JHTML::_('date', $this->event->startdate, 'd/m/Y', true);
													?>
												</td>
												<td class="text-left"><?php echo $this->utilities->getFormattedPrice($type->price);?></td>
												<?php if ($ExclusiveFee)
													{ ?>
												<td class="text-left"><?php echo $this->utilities->getFormattedPrice($item->totalFee);?>
													<?php } ?>
												<td class="text-left">
													<?php echo $this->utilities->getFormattedPrice($item->totalPrize);?>
												</td>
											</tr>
											<?php
												}
												?>
											<tr>
												<?php echo $emptyTableaHead;?>
												<td class="thick-line text-left">
													<strong><?php echo Text::_('COM_JTICKETING_PRODUCT_TOTAL'); ?></strong>
												</td>
												<td class="thick-line text-lfet">
													<span><?php echo $this->utilities->getFormattedPrice($this->orderinfo->getNetAmount());?> </span>
												</td>
											</tr>
											<?php
											if ($exclusiveOrderFee)
												{
												?>
											<tr>
												<?php echo $emptyTableaHead;?>
												<td class="thick-line text-left">
													<strong><?php echo Text::_('COM_JTICKETING_ORDER_TOTAL_FEE'); ?></strong>
												</td>
												<td class="thick-line text-lfet">
													<span><?php echo $this->orderinfo->getFee();?></span>
												</td>
											</tr>
											<?php
												}

												if ($this->orderinfo->get('coupon_discount') > 0)
												{
													?>
											<tr>
												<?php echo $emptyTableaHead;?>
												<td class="thick-line text-left">
													<strong><?php echo sprintf(Text::_('COM_JTICKETING_PRODUCT_DISCOUNT'), $this->orderinfo->getCouponCode()); ?>
													</strong>
												</td>
												<td class="no-line text-left">
													<span id= "coupon_discount" >
													<?php echo $this->orderinfo->getCouponDiscount();?>
													</span>
												</td>
											</tr>
											<tr class="dis_tr">
												<?php echo $emptyTableaHead;?>
												<td class="thick-line text-left">
													<strong><?php echo Text::_('COM_JTICKETING_NET_AMT_PAY');?></strong>
												</td>
												<td class="no-line text-left">
													<span id= "total_dis_cop" >
													<?php
														echo $this->utilities->getFormattedPrice($this->orderinfo->getAmount(false));
														?>
													</span>
												</td>
											</tr>
											<?php
												}
													if ($this->orderinfo->getOrderTax() > 0)
													{
														$taxDetails = new Registry($this->orderinfo->getTaxDetails());

														foreach ($taxDetails as $taxDetail)
														{
															foreach ($taxDetail->breakup as $breakup)
															{
														?>
															<tr>
														<?php echo $emptyTableaHead;?>
																<td class="thick-line text-lfet">
																	<strong>
																	<?php echo Text::sprintf('TAX_AMOOUNT', $breakup->percentage) . "%"; ?>
																	</strong>
																</td>
																<td class="no-line text-left">
																	<span id= "tax_amt">
																	<?php echo $this->utilities->getFormattedPrice($breakup->value); ?>
																	</span>
																</td>
															</tr>
														<?php
														}
													}
												}

												?>
											<tr>
												<?php echo $emptyTableaHead;?>
												<td class="thick-line text-left">
													<strong><?php echo Text::_('COM_JTICKETING_ORDER_TOTAL'); ?></strong>
												</td>
												<td class="no-line text-left">
													<strong>
													<span id="final_amt_pay"><?php echo $this->utilities->getFormattedPrice($this->orderinfo->getAmount(false)); ?>
													</span>
													</strong>
												</td>
											</tr>
											<?php
											if ($this->orderinfo->getStatus() != COM_JTICKETING_CONSTANT_ORDER_STATUS_COMPLETED && $this->orderinfo->getStatus() != COM_JTICKETING_CONSTANT_ORDER_STATUS_INCOMPLETE)
												{
													?>
											<tr>
												<?php echo $emptyTableaHead;?>
												<td></td>
												<td class="thick-line text-left">

												<?php
													$jtRouteHelper = new JTRouteHelper;
													$paymentLink = $jtRouteHelper->JTRoute('index.php?option=com_jticketing&view=order&layout=payment&orderId=' . $this->orderinfo->id, false);
												?>
													<a href="<?php echo $paymentLink; ?>" <?php echo $target; ?> class="btn btn-sm btn-primary no-print"><?php echo Text::_('COM_JTICKETING_RETRY_PAYMENT'); ?>
													</a>
												</td>
											</tr>
											<?php
												}
												?>
										</tbody>
									</table>
								</div>
							</div>
						</div>
					</div>
				</div>
				<div class="row center">
					<div class="col-xs-12">								
						<?php
							if ($this->orderinfo->processor=="bycheck" || $this->orderinfo->processor=="byorder")
							{
								?>
							<h5>
								<strong>
									<?php echo Text::_('COM_JTICKETING_PAYMENT_INFO'); ?>
									 <?php //echo $eventStartDate; ?>
								</strong>
							</h5>
							<div class="pay-info"></div>
							<address>
								<?php echo $this->jticketingparams->get('plugin_mail','');?>
							</address>
						<?php
							}
						?>
					</div>
				</div>
				
				<div class="row center">
					<div class="col-xs-12 text-center">
						<h4>
						<span class="font-700 valign-bottom">THANK YOU</span>
<!--
						<span><img src="images/thankyou-invoice.png"/></span>
-->
						</h4>
					</div>
<!--
					<div class="col-xs-12">
						<img src="images/invoice-footer.png" style="width:100%;"/>
					</div>
-->
				</div>
				
				
			</div>
		</div>
	</div>
</div>


<div style="clear:both;"></div>
<div class="col-xs-12" id="html-container"></div>


<script type="text/javascript">
	var rootUrl = "<?php echo $rootUrl?>";
	var orderID = "<?php echo $this->orderinfo->id;?>";
	jtSite.orders.initOrdersJs();
</script>
