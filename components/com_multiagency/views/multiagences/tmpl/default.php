<?php
/**
 * @version    CVS: 1.0.0
 * @package    Com_Multiagency
 * @author     Techjoomla <contact@techjoomla.com>
 * @copyright  2017 Techjoomla
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */
// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

JHtml::addIncludePath(JPATH_COMPONENT . '/helpers/html');
JHtml::_('bootstrap.tooltip');
JHtml::_('behavior.multiselect');
JHtml::_('formbehavior.chosen', 'select');
$params = JComponentHelper::getParams('com_multiagency');
$user       = JFactory::getUser();
$userId     = $user->id;
$listOrder  = $this->state->get('list.ordering');
$listDirn   = $this->state->get('list.direction');
$canCreate  = $user->authorise('core.create', 'com_multiagency') && file_exists(JPATH_COMPONENT . DIRECTORY_SEPARATOR . 'models' . DIRECTORY_SEPARATOR . 'forms' . DIRECTORY_SEPARATOR . 'multiagencyform.xml');
$canEdit    = $user->authorise('core.edit', 'com_multiagency') && file_exists(JPATH_COMPONENT . DIRECTORY_SEPARATOR . 'models' . DIRECTORY_SEPARATOR . 'forms' . DIRECTORY_SEPARATOR . 'multiagencyform.xml');
$canCheckin = $user->authorise('core.manage', 'com_multiagency');
$canChange  = $user->authorise('core.edit.state', 'com_multiagency');
$canDelete  = $user->authorise('core.delete', 'com_multiagency');
?>
<form action="<?php echo JRoute::_('index.php?option=com_multiagency&view=multiagences'); ?>" method="post" name="adminForm" id="adminForm">
<div class="row">
	<div class="col-xs-12">
		<div class="page-header">
			<h2 itemprop="name">
				<?php echo JText::_("COM_MULTIAGENCY_TITLE_LIST_VIEW_MULTIAGENCES");?>
			</h2>
		</div>
	</div>
	<div class="col-xs-12">
		<div id="filter-progress-bar" class="row">
			<div class="col-xs-12 col-sm-6 marginb10">
				<div class="filter-search input-group">
					<!--<label for="filter_search" class="element-invisible">
						<?php echo JText::_('JSEARCH_FILTER'); ?>
					</label>-->
					<input type="text" name="filter_search" id="filter_search"
						placeholder="<?php echo JText::_('JSEARCH_FILTER'); ?>"
						value="<?php echo $this->escape($this->state->get('filter.search')); ?>"
						title="<?php echo JText::_('JSEARCH_FILTER'); ?>"/>
					<button class="btn btn-primary marginr5" type="submit"
						title="<?php echo JText::_('JSEARCH_FILTER_SUBMIT'); ?>">
						<i class="icon-search"></i></button>
					<button class="btn btn-basic" id="clear-search-button" type="button"
					title="<?php echo JText::_('JSEARCH_FILTER_CLEAR'); ?>"><?php echo JText::_('COM_MULTIAGENCY_SEARCH_FILTER_CLEAR'); ?>
						</button>
				</div>
			</div>
			<div class="col-xxxs-12 col-xs-12 col-sm-6 marginb10 text-right">
				<?php if ($canCreate) : ?>
					<a href="<?php echo JRoute::_('index.php?option=com_multiagency&task=multiagencyform.edit&id=0', false, 0); ?>" class="btn btn-primary">
						<?php echo JText::_('COM_MULTIAGENCY_ADD_ITEM'); ?>
					</a>
				<?php endif; ?>

				<!--<label for="limit"
				   class="element-invisible">
				<?php echo JText::_('JFIELD_PLG_SEARCH_SEARCHLIMIT_DESC'); ?>
				</label>-->
				<?php echo $this->pagination->getLimitBox(); ?>
			</div>
		</div>
	</div>
	<div class="col-xs-12">

		<?php
		if (!empty($this->items))
		{
		?>
		<table class="table table-striped" id="multiagencyList">
			<thead>
				<tr>
					<?php if (isset($this->items[0]->state)): ?>
<!--
					<th width="5%">
						<?php //echo JHtml::_( 'grid.sort', 'JPUBLISHED', 'a.state', $listDirn, $listOrder); ?>
					</th>
-->
					<?php endif; ?>
					<th class=''>
						<?php echo JHtml::_( 'grid.sort', 'COM_MULTIAGENCY_MULTIAGENCES_ID', 'a.id', $listDirn, $listOrder); ?>
					</th>
					<th class=''>
						<?php echo JHtml::_( 'grid.sort', 'COM_MULTIAGENCY_MULTIAGENCES_TITLE', 'a.title', $listDirn, $listOrder); ?>
					</th>
					<th class=''>
						<?php echo JHtml::_( 'grid.sort', 'COM_MULTIAGENCY_MULTIAGENCES_MANAGER_NAME', 'b.name', $listDirn, $listOrder); ?>
					</th>
					<?php if ($canEdit || $canDelete): ?>
					<th class="center">
						<?php echo JText::_( 'COM_MULTIAGENCY_MULTIAGENCES_ACTIONS'); ?>
					</th>
					<?php endif; ?>
				</tr>
			</thead>
			<tfoot>
				<tr class="pagers">
					<td colspan="<?php echo isset($this->items[0]) ? count(get_object_vars($this->items[0])) : 5; ?>">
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
					<?php if (isset($this->items[0]->state)) : ?>
					<?php $class=( $canChange) ? 'active' : 'disabled'; ?>
<!--
					<td class="center">
						<a class=" <?php echo $class; ?>" href="<?php echo ($canChange) ? JRoute::_('index.php?option=com_multiagency&task=multiagency.publish&id=' . $item->id . '&state=' . (($item->state + 1) % 2), false, 2) : '#'; ?>">
							<?php if ($item->state == 1): ?>
							<i class="fa fa-check-square-o" aria-hidden="true"></i>
							<?php else: ?>
							<i class="fa fa-square-o" aria-hidden="true"></i>
							<?php 	endif; ?>
						</a>
					</td>
-->
					<?php endif; ?>
					<td>
						<?php echo $item->id; ?>
					</td>
					<td>
						<?php //if (isset($item->checked_out) && $item->checked_out) : ?>
						<?php //echo JHtml::_( 'jgrid.checkedout', $i, $item->name, $item->checked_out_time, 'multiagences.', $canCheckin); ?>
						<?php //endif; ?>
						<?php echo $this->escape($item->title);?>
					</td>
					<td>
						<?php echo $item->manager_name; ?> </td>
					<?php if ($canEdit || $canDelete): ?>
					<td class="center">
						<?php if ($canEdit): ?>
						<a href="<?php echo JRoute::_('index.php?option=com_multiagency&task=multiagencyform.edit&id=' . $item->id, false, 2); ?>" class="btn btn-mini" type="button" title="<?php echo Text::_('COM_MULTIAGENCY_EDIT_AGENCY'); ?>"><i class="icon-edit" ></i></a>
						<?php endif; ?>
						<a href="<?php echo JRoute::_('index.php?option=com_multiagency&view=licence', false, 2); ?>" class="btn btn-mini" type="button" title="<?php echo Text::_('COM_MULTIAGENCY_ASSIGN_LICENCE'); ?>"><i class="icon-book" aria-hidden="true"></i>
						<?php if ($canDelete): ?>
						<a href="<?php echo JRoute::_('index.php?option=com_multiagency&view=userform', false, 2); ?>" class="btn btn-mini" type="button" title="<?php echo Text::_('COM_MULTIAGENCY_ASSIGN_USER_TO_AGENCY'); ?>"><i class="icon-user" aria-hidden="true"></i>
						<a href="<?php echo JRoute::_('index.php?option=com_multiagency&task=multiagencyform.remove&id=' . $item->id, false, 2); ?>" class="btn btn-mini delete-button" type="button"><i class="icon-trash" ></i></a>
						<?php endif; ?>
					</td>
					<?php endif; ?>

				</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		}
		else
		{
			?>
			<div class="clearfix">&nbsp;</div>
			<div class="alert alert-info"><?php echo JText::_("COM_MULTIAGENCY_NO_RECORDS_FOUND");?></div>
			<?php
		}
		?>
	<input type="hidden" name="task" value="" />
	<input type="hidden" name="boxchecked" value="0" />
	<input type="hidden" name="filter_order" value="<?php echo $listOrder; ?>" />
	<input type="hidden" name="filter_order_Dir" value="<?php echo $listDirn; ?>" />
	<?php echo JHtml::_( 'form.token'); ?>
		</div>
</div>
</form>

<script type="text/javascript">
	jQuery(document).ready(function() {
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

