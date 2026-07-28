<?php
/**
 * @package     TJLms
 * @subpackage  com_shika
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2019 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;

?>
	<?php
	if ($this->checkIfUserEnroled == 1 && !$this->item->allowBuy && !$this->item->allowEnroll && $this->item->userOrder->status == "C")
	{
		$this->sub_msg = ($this->item->userEnrollment->unlimited_plan) ? Text::_('COM_TJLMS_UNLIMITED_SUB_PLAN') : Text::sprintf('COM_TJLMS_SUB_PLAN_EXPIRE_DATE', $this->item->userEnrollment->end_time);
		?>

		<div class="center alert alert-success"><?php echo $this->sub_msg;?></div>
	<?php
	}
	elseif ($this->item->userEnrollment->expired == 1 && $this->item->allowBuy)
	{
		?>
		<div class="center alert alert-danger"><?php echo Text::_('COM_TJLMS_SUBS_EXPIRED');?></div>
	<?php
	}

	if ($this->item->userOrder->status != "C" || ($this->item->userOrder->status == "C") && $this->item->userEnrollment->expired == 1)
	{?>
		<div class="enrollHtml panel panel-default bg-transparent">
<!--
			<h6 class="font-600 py-10">AVAILABLE SUBSCRIPTION PLANS</h6>
-->
			<div class="panel-content tjlms_course_plan">
				<table class="table table-condensed mb-0">
					<div class="tabs mt-5 mb-15">
						<?php
							$tab = 1;

							echo JHtml::_('bootstrap.startTabSet', 'fieldMyTab', array('active' => 'tab1'));
							foreach ($this->item->subscriptionPlans as $sub_plans)
							{
									if ($sub_plans->time_measure == 'unlimited')
									{
										$timeMeasure = $sub_plans->time_measure;
									}
									else
									{
										$timeMeasure = $sub_plans->duration." ".$sub_plans->time_measure;
									}

								echo JHtml::_('bootstrap.addTab', 'fieldMyTab', 'tab' . $tab, $timeMeasure);?>

								<?php
								if ($this->oluser_id->guest == 1)
								{
									$buyLinkGuest = 'index.php?option=com_tjlms&view=buy&course_id=' . $courseData['id'] . '&Itemid=' . $courseItemId;
									$msg = Text::_('COM_TJLMS_LOGIN');
									$url = base64_encode($buyLinkGuest);
									?>
									<div class="mt-30">
										<a data-bs-toggle="modal" data-bs-target="#login-modal-151">
											<button  title="<?php echo Text::_('COM_TJLMS_LOGIN'); ?>" class="btn btn-primary ripple mt-10" type="button" id="paid_course_button" ><?php echo Text::_('COM_TJLMS_COURSE_BUY_NOW')?> | <?php echo $this->tjlmshelperObj->getFromattedPrice($sub_plans->price, $currency); ?>
											</button>
										</a>
									</div>
								<?php
								}
								else
								{
									$buy_link = $this->tjlmshelperObj->tjlmsRoute('index.php?option=com_tjlms&view=buy&course_id='.$this->course_id . '&planId=' . $sub_plans->id);

									$buyButtonText = ($renew != 1) ? Text::_('COM_TJLMS_COURSE_BUY_NOW') :  Text::_('COM_TJLMS_COURSE_RENEW_NOW');
									?>
									<div class="mt-30">
										<button  title="<?php echo
										JText::_('COM_TJLMS_BUYNOW_BTN_TOOLTIP'); ?>" class="btn btn-default" type="button" id="paid_course_button" onclick="window.location.href='<?php	echo $buy_link; ?>'"><?php	echo $buyButtonText;	?> | <?php echo $this->tjlmshelperObj->getFromattedPrice($sub_plans->price, $currency);	?></button>
									</div>
									<?php
								}
								?>
								<?php
							$tab++;
								echo JHtml::_('bootstrap.endTab');
							}
								echo JHtml::_('bootstrap.endTabSet');

						?>
					</div>
				</table>

		<?php if ($this->item->userOrder->id && $this->item->userOrder->status == "P"){ ?>
				<div class="alert alert-warning"><?php	echo Text::_('TJLMS_ORDER_PENDING_STATE');	?></div>
		<?php }
			elseif (!empty($this->item->userOrder) && $this->item->allowBuy && $this->item->userEnrollment->expired != 1)
			{
				switch ($this->item->userOrder->status)
				{
					case 'D':
						$orderStatus = Text::_('LMS_PSTATUS_DECLINED');
					break;
					case 'E':
						$orderStatus = Text::_('LMS_PSTATUS_FAILED');
					break;
					case 'UR':
						$orderStatus = Text::_('LMS_PSTATUS_UNDERREVIW');
					break;
					case 'RF':
						$orderStatus = Text::_('LMS_PSTATUS_REFUNDED');
					break;
					case 'CRV':
						$orderStatus = Text::_('LMS_PSTATUS_CANCEL_REVERSED');
					break;
					case 'RV':
						$orderStatus = Text::_('LMS_PSTATUS_REVERSED');
					break;
				}

				?>
					<div class="alert alert-warning"><?php	echo JText::sprintf('TJLMS_ORDER_STATE', $orderStatus);	?></div>
					<?php
			}
			?>


		</div>
	</div>
<?php
	}
?>



