<?php
/**
 * @package     Multiagency
 * @subpackage  multiagency
 *
 * @copyright   Copyright (C) 2009 - 2019 Techjoomla. All rights reserved.
 * @license     http:/www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */

// No direct access
defined('_JEXEC') or die();

/** @var $this MultiagencyViewEnrollments */

use Joomla\CMS\HTML\HTMLHelper;

$listOrder = $this->escape($this->state->get('list.ordering'));
$listDirn = $this->escape($this->state->get('list.direction'));
?>
<div class="container-fluid">
	<!--filter section-->
	<div class="row hidden-phone mt-10 mb-10">
		<div class=" col-md-6 pl-0">
			<div class="">
				<?php if ($this->type != 'reco'): ?>
					<?php echo $this->filterForm->getInput('subuserfilter','filter');?>
				<?php endif; ?>
			</div>
		</div>
		<div class="hidden-sm  col-md-6 pr-0 pull-right">
		<span class="pull-right"><?php // echo $this->pagination->getLimitBox();?></span>
		</div>
	</div>
	<div class="clearfix" ></div>

	<!--/filter section-->
	<div class="row overflow-y-auto"
		id="<?php echo ($this->type == 'reco') ? 'recommend-table-container' : 'assign-table-container';?>">
		<table class="table table-striped new mb-0" id="usersList">
			<!-- TABLE HEADER -->
			<thead>
				<tr>
					<th width="1%">
						<?php
						$disableCheck = '';
						if (empty($this->items))
						:
							$disableCheck = 'disabled';
							?>
							<?php endif;?>
						<input type="checkbox" name="checkall-toggle" value=""
						title="<?php echo JText::_('JGLOBAL_CHECK_ALL'); ?>"
						onclick="Joomla.checkAll(this)" <?php echo $disableCheck;?> />
					</th>
					<th class='left'>
						<?php echo HTMLHelper::_('grid.sort',  'COM_MULTIAGENCY_ENROLMENT_USER_NAME', 'u.name', $listDirn, $listOrder); ?>
						<div class="hidden-phone">
						</div>
					</th>
					<th class='left'>
						<?php echo HTMLHelper::_('grid.sort',  'COM_MULTIAGENCY_ENROLMENT_USER_USERNAME', 'u.username', $listDirn, $listOrder); ?>
					</th>
					<th class='left'>
					<?php echo HTMLHelper::_('grid.sort',  'COM_MULTIAGENCY_ENROLMENT_USERID', 'u.id',$listDirn, $listOrder); ?>
					</th>
				</tr>
			</thead>

			<!-- TABLE BODY -->
			<tbody>
				<!-- NO USER FOUND -->
			<?php if (empty($this->items)): ?>
			<tr>
					<td colspan="5" class="alert alert-warning center"><?php echo JText::_('COM_MULTIAGENCY_NO_USERS_FOUND'); ?></td>
				</tr>
			<?php endif;?>
				<?php foreach ($this->items as $i => $item): ?>
					<tr id="rocommenToUser<?php echo $item->user_id; ?>">
					<td class="center">
							<?php echo HTMLHelper::_('grid.id', $i, $item->user_id, false, 'cid'); ?>
						</td>
					<td><?php echo $item->name;?></td>
					<td id='username<?php echo $item->id?>'><?php echo $item->username;?></td>
					<td><?php echo $item->user_id; ?></td>
				</tr>
				<?php endforeach;?>
			</tbody>
			<tfoot>
				<tr>
					<td colspan="5" class="center text-center">
						<div class="pager my-0">
							<?php echo $this->pagination->getListFooter(); ?>
						</div>
					</td>
				</tr>
			</tfoot>
		</table>
	</div>
</div>
