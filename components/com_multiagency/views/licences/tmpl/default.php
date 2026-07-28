<?php
/**
 * @version    CVS: 1.0.0
 * @package    Com_Multiagency
 * @author     Techjoomla <contact@techjoomla.com>
 * @copyright  2017 Techjoomla
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */
// No direct access
defined('_JEXEC') or die();

JHtml::addIncludePath(JPATH_COMPONENT . '/helpers/html');
JHtml::_('bootstrap.tooltip');
JHtml::_('behavior.multiselect');
JHtml::_('formbehavior.chosen', 'select');

$user = JFactory::getUser();
$userId = $user->id;
$listOrder = $this->state->get('list.ordering');
$listDirn = $this->state->get('list.direction');
$canCreate = $user->authorise('core.create', 'com_multiagency') &&
		 file_exists(JPATH_COMPONENT . DIRECTORY_SEPARATOR . 'models' . DIRECTORY_SEPARATOR . 'forms' . DIRECTORY_SEPARATOR . 'licenceform.xml');
$canEdit = $user->authorise('core.edit', 'com_multiagency') &&
		 file_exists(JPATH_COMPONENT . DIRECTORY_SEPARATOR . 'models' . DIRECTORY_SEPARATOR . 'forms' . DIRECTORY_SEPARATOR . 'licenceform.xml');
$canCheckin = $user->authorise('core.manage', 'com_multiagency');
$canChange = $user->authorise('core.edit.state', 'com_multiagency');
$canDelete = $user->authorise('core.delete', 'com_multiagency');
?>

<form action="<?php echo JRoute::_('index.php?option=com_multiagency&view=licences'); ?>" method="post" name="adminForm" id="adminForm">
	<div class="page-header">
		<h2><?php echo JText::_("COM_MULTIAGENCY_TITLE_LIST_VIEW_LICENCES");?></h2>
	</div>

	<!--Filters start-->
	<?php echo JLayoutHelper::render('default_filter', array('view' => $this), dirname(__FILE__)); ?>
	<div class="col-xs-12">
		<div class="col-xs-4 col-sm-2 pull-right filter-container page_count">
			<label for="limit" class="element-invisible pull-left padding5 small">
				<?php echo JText::_('JGLOBAL_DISPLAY_NUM'); ?>
			</label>
			<div class="pull-left">
				<?php echo $this->pagination->getLimitBox(); ?>
			</div>
		</div>
		<div class="col-xs-4 col-sm-2 pull-right">
			<?php if ($canCreate) : ?>
				<a href="<?php echo JRoute::_('index.php?option=com_multiagency&task=licence.edit&id=0', false, 0); ?>" class="btn btn-primary btn-small pull-right"><i class="icon-plus"></i> <?php echo JText::_('COM_MULTIAGENCY_ADD_ITEM_LICENCE'); ?></a>
			<?php endif; ?>
		</div>
	</div>
	<!--Filters end-->

	<table class="table table-striped" id="licenceList">
		<?php if (!empty($this->items)) { ?>
			<thead>
				<tr>
					<th><?php echo JHtml::_('grid.sort',  'COM_MULTIAGENCY_LICENCES_ID', 'a.id', $listDirn, $listOrder); ?></th>
					<th><?php echo JHtml::_('grid.sort',  'COM_MULTIAGENCY_LICENCES_COURSE_ID', 'course.title', $listDirn, $listOrder); ?></th>
					<th><?php echo JHtml::_('grid.sort',  'COM_MULTIAGENCY_FORM_LBL_LICENCE_MULTIAGENCY_ID', 'multiagency.title', $listDirn, $listOrder); ?></th>
					<th><?php echo JHtml::_('grid.sort',  'COM_MULTIAGENCY_LICENCES_TOTAL_LICENCES', 'a.total_seats', $listDirn, $listOrder); ?></th>
					<th><?php echo JHtml::_('grid.sort',  'COM_MULTIAGENCY_LICENCES_USED_LICENCES', 'a.used_seats', $listDirn, $listOrder); ?></th>
					<th><?php echo JHtml::_('grid.sort',  'COM_MULTIAGENCY_FORM_LBL_LICENCE_START_DATE', 'a.start_date', $listDirn, $listOrder); ?></th>
					<th><?php echo JHtml::_('grid.sort',  'COM_MULTIAGENCY_FORM_LBL_LICENCE_END_DATE', 'a.end_date', $listDirn, $listOrder); ?></th>
					<!--th><?php echo JHtml::_('grid.sort',  'COM_MULTIAGENCY_FORM_LBL_LICENCE_COMMENT', 'a.comment', $listDirn, $listOrder); ?></th-->

					<?php if ($canEdit || $canDelete): ?>
						<th class="center"><?php echo JText::_('COM_MULTIAGENCY_LICENCES_ACTIONS'); ?></th>
					<?php endif; ?>
				</tr>
			</thead>

			<tfoot>
				<tr>
					<td colspan="<?php echo isset($this->items[0]) ? count(get_object_vars($this->items[0])) : 10; ?>">
						<?php echo $this->pagination->getListFooter(); ?>
					</td>
				</tr>
			</tfoot>
			<tbody>
				<?php foreach ($this->items as $i => $item) : ?>
					<?php $canEdit = $user->authorise('core.edit', 'com_multiagency'); ?>
					<?php if (!$canEdit && $user->authorise('core.edit.own', 'com_multiagency')): ?>
						<?php $canEdit = JFactory::getUser()->id == $item->created_by; ?>
					<?php endif; ?>
					<tr class="row<?php echo $i % 2; ?>">
						<td><?php echo $item->id; ?></td>
						<td><?php echo $item->title; ?></td>
						<td><?php echo $item->multiagencyname; ?></td>
						<td><?php echo $item->total_seats; ?></td>
						<td><?php echo $item->used_seats; ?></td>
						<td><?php $start_date =  JHtml::date($item->start_date, 'd-m-Y'); echo $start_date; ?></td>
						<td><?php $end_date = JHtml::date($item->end_date, 'd-m-Y'); echo $end_date; ?></td>
						<!--td><?php echo $item->comment; ?></td-->

						<?php if ($canEdit || $canDelete): ?>
							<td class="center">
								<?php if (isset($this->items[0]->state)){?>
									<?php $class = ($canChange) ? 'active' : 'disabled'; ?>
										<!--
										<a class="btn btn-micro <?php echo $class; ?>" href="<?php echo ($canChange) ? JRoute::_('index.php?option=com_multiagency&task=licence.publish&id=' . $item->id . '&state=' . (($item->state + 1) % 2), false, 2) : '#'; ?>">
										<?php if ($item->state == 1){ ?>
											<i class="icon-publish"></i>
										<?php } else{ ?>
											<i class="icon-unpublish"></i>
										<?php } ?>
										</a> -->
								<?php } ?>

								<?php if ($canEdit): ?>
									<a href="<?php echo JRoute::_('index.php?option=com_multiagency&task=licence.edit&id=' . $item->id, false, 2); ?>" class="btn btn-mini" type="button">
										<i class="icon-edit" aria-hidden="true"></i>
									</a>
								<?php endif; ?>

								<?php if ($canDelete): ?>
									<a href="<?php echo JRoute::_('index.php?option=com_multiagency&task=licence.remove&id=' . $item->id, false, 2); ?>" class="btn btn-mini delete-button" type="button">
										<i class="icon-trash"></i></a>
								<?php endif; ?>
							</td>
						<?php endif; ?>
					</tr>
				<?php endforeach; ?>
			</tbody>
		<?php } else { ?>
			<div class="clearfix">&nbsp;</div>
			<div class="alert alert-info"><?php echo JText::_("COM_MULTIAGENCY_NO_RECORDS_FOUND");?></div>
		<?php } ?>
	</table>
	<input type="hidden" name="task" value="" />
	<input type="hidden" name="boxchecked" value="0" />
	<input type="hidden" name="filter_order" value="<?php echo $listOrder; ?>" />
	<input type="hidden" name="filter_order_Dir" value="<?php echo $listDirn; ?>" />
	<?php echo JHtml::_('form.token'); ?>
</form>


<script type="text/javascript">

	jQuery(document).ready(function () {
		jQuery('.delete-button').click(deleteItem);
			jQuery('#clear-search-button').on('click', function () {
			jQuery('#filter_search').val('');
			jQuery('#adminForm').submit();
		});
	});

	function deleteItem() {

		if (!confirm("<?php echo JText::_('COM_MULTIAGENCY_DELETE_MESSAGE'); ?>")) {
			return false;
		}
	}
</script>

