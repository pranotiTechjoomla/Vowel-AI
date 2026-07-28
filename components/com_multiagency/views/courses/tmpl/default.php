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
use Joomla\String\Inflector;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;

JHtml::addIncludePath(JPATH_COMPONENT . '/helpers/html');
JHtml::_('bootstrap.tooltip');
JHTML::_('behavior.modal', 'a.tjmodal');
JHtml::_('behavior.multiselect');
JHtml::_('formbehavior.chosen', 'select');
JLoader::register('MultiagencyFrontendHelpers', JPATH_COMPONENT . '/helpers/multiagency.php');
JHtml::script( JUri::root().'media/com_tjlms/js/tjlms.js' );

JLoader::import('components.com_tjlms.helpers.main', JPATH_SITE);
$tjlmsHelper = new ComtjlmsHelper;

$user       = JFactory::getUser();
$userId     = $user->get('id');
$listOrder  = $this->state->get('list.ordering');
$listDirn   = $this->state->get('list.direction');
$canCreate  = $user->authorise('core.create', 'com_multiagency') && file_exists(JPATH_COMPONENT . DIRECTORY_SEPARATOR . 'models' . DIRECTORY_SEPARATOR . 'forms' . DIRECTORY_SEPARATOR . 'multiagencyform.xml');
$canEdit    = $user->authorise('core.edit', 'com_multiagency') && file_exists(JPATH_COMPONENT . DIRECTORY_SEPARATOR . 'models' . DIRECTORY_SEPARATOR . 'forms' . DIRECTORY_SEPARATOR . 'multiagencyform.xml');
$canCheckin = $user->authorise('core.manage', 'com_multiagency');
$canChange  = $user->authorise('core.edit.state', 'com_multiagency');
$canDelete  = $user->authorise('core.delete', 'com_multiagency');

$MultiagencyFrontendHelpers = new MultiagencyFrontendHelpers;
?>
<form action="<?php echo JRoute::_('index.php?option=com_multiagency&view=courses'); ?>" method="post" name="adminForm" id="adminForm">
	<legend><?php echo JText::_("COM_MULTIAGENCY_TITLE_LIST_VIEW_COURSES");?></legend>
	<div class="clearfix">&nbsp;</div>
	<div class="clearfix">&nbsp;</div>
	<div id="filter-progress-bar" class="btn-toolprogress-bar">
		<div class="filter-search btn-group pull-left">
			<label for="filter_search" class="element-invisible">
				<?php echo JText::_('JSEARCH_FILTER'); ?>
			</label>
			<input type="text" name="filter_search" id="filter_search"
					placeholder="<?php echo JText::_('JSEARCH_FILTER'); ?>"
					value="<?php echo $this->escape($this->state->get('filter.search')); ?>"
					title="<?php echo JText::_('JSEARCH_FILTER'); ?>"/>
		</div>
		<div class="pull-left">
			<button class="btn btn-default" type="submit"
					title="<?php echo JText::_('JSEARCH_FILTER_SUBMIT'); ?>">
				<i class="icon-search"></i>
			<button class="btn btn-default" id="clear-search-button" type="button"
					title="<?php echo JText::_('JSEARCH_FILTER_CLEAR'); ?>"><?php echo JText::_('COM_MULTIAGENCY_SEARCH_FILTER_CLEAR'); ?>
		</div>
		<div class="btn-group pull-right hidden-xm">
			<label for="limit"
				   class="element-invisible">
				<?php echo JText::_('JFIELD_PLG_SEARCH_SEARCHLIMIT_DESC'); ?>
			</label>
			<?php echo $this->pagination->getLimitBox(); ?>
		</div>
	</div>
	<div class="clearfix">&nbsp;</div>
		<?php
		if (!empty($this->items))
		{
		?>
		<table class="table table-striped" id="multiagencyList">
			<thead>
				<tr>
<!--
					<?php //if (isset($this->items[0]->state)): ?>
					<th width="5%">
						<?php //echo JHtml::_( 'grid.sort', 'JPUBLISHED', 'a.state', $listDirn, $listOrder); ?>
					</th>
					<?php //endif; ?>
-->
					<th class=''>
						<?php echo JHtml::_( 'grid.sort', 'COM_MULTIAGENCY_LICENCES_COURSE_ID', 'b.title', $listDirn, $listOrder); ?>
					</th>
					<th class=''>
						<?php echo JHtml::_( 'grid.sort', 'COM_MULTIAGENCY_LICENCES_TOTAL_LICENCES', 'a.total_seats', $listDirn, $listOrder); ?>
					</th>
					<th class=''>
						<?php echo JHtml::_( 'grid.sort', 'COM_MULTIAGENCY_LICENCES_AVAILABLE_LICENCES', 'a.used_seats', $listDirn, $listOrder); ?>
					</th>
					<th scope=''>
					<?php echo Text::_('COM_MULTIAGENCY_LICENCES_PLAN_DURATION'); ?>
					</th>
					<th class=''>
						<?php echo Text::_('COM_MULTIAGENCY_LICENCES_PLAN_EXPIRY'); ?>
					</th>
					<th class=''>
						<?php echo JTEXT::_('COM_MULTIAGENCY_LICENCES_ACTIONS'); ?>
					</th>
<!--
					<?php //if ($canEdit || $canDelete): ?>
					<th class="center">
						<?php //echo JText::_( 'COM_MULTIAGENCY_MULTIAGENCES_ACTIONS'); ?>
					</th>
					<?php //endif; ?>
-->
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
<!--
				<tr class="row<?php //echo $i % 2; ?>">
					<?php //if (isset($this->items[0]->state)) : ?>
					<?php// $class=( $canChange) ? 'active' : 'disabled'; ?>
					<td class="center">
						<a class="btn btn-micro <?php //echo $class; ?>" href="<?php //echo ($canChange) ? JRoute::_('index.php?option=com_multiagency&task=multiagency.publish&id=' . $item->id . '&state=' . (($item->state + 1) % 2), false, 2) : '#'; ?>">
							<?php //if ($item->state == 1): ?>
							<i class="icon-publish"></i>
							<?php //else: ?>
							<i class="icon-unpublish"></i>
							<?php//endif; ?>
						</a>
					</td>
					<?php //endif; ?>
-->

					<td>
						<a href="<?php echo Route::_('index.php?option=com_tjlms&view=course&id=' . $item->course_id);?>" target="_blank"><?php echo $item->title; ?></a>
					</td>
					<td>
						<?php echo $item->total_seats; ?>
					</td>
					<td>
						<?php $availableSeats = ($item->total_seats)-($item->used_seats);
								echo $availableSeats;
						?>
					</td>
					<td>
						<?php echo ($item->duration > 1)? $item->duration . ' ' . Inflector::getInstance()->toPlural($item->time_measure) : $item->duration . ' ' . $item->time_measure;?>
					</td>
					<td>
						<?php echo HTMLHelper::date($item->end_date, Text::_('COM_MULTIAGENCY_LICENCE_DATE_FORMAT')); ?>
					</td>
					<td>
<!--
					<a href="<?php //echo JRoute::_('index.php?option=com_multiagency&task=multiagencyform.edit&id=' . $item->id, false, 2); ?>" class="btn btn-mini" type="button"><?php //echo JTEXT::_('COM_MULTIAGENCY_COURSES_ACTIONS_VIEW_REPORTS');?></a>
-->

						<?php if ($MultiagencyFrontendHelpers->isValidSubscription($item->multiagency_id, $item->course_id)) {?>
						<!--a href="<?php echo JRoute::_('index.php?option=com_tjlms&view=enrolment&selectedcourse=' . $item->course_id . '&Itemid=' . $this->orderItemid, false, 2); ?>" type="button"><?php echo JTEXT::_('COM_MULTIAGENCY_COURSES_ACTIONS_MANAGE_ENROLLMENTS');?></a>
						<a href="" type="button"></a-->

						<?php
						//~ $assignLink = $tjlmsHelper->tjlmsRoute( 'index.php?option=com_tjlms&view=enrolluser&tmpl=component&selectedcourse[]=' . $item->course_id . '&course_al=' . $item->access . '&type=assign', false); ?>
						<?php
						$assignLink = $tjlmsHelper->tjlmsRoute( 'index.php?option=com_multiagency&view=enrollments&tmpl=component&selectedcourse[]=' . $item->course_id . '&course_al=' . $item->access . '&type=enroll' . '&plan_id=' . $item->plan_id . '&licence_id=' . $item->id, false); ?>

						<a class="btn btn-primary" onclick="openAssignRecommendPopups('<?php echo $assignLink;?>')" id="assign-modal-link" >
							<?php echo JTEXT::_('COM_MULTIAGENCY_COURSES_ACTIONS_MANAGE_ENROLLMENTS');?>
						</a>
						<?php }?>
					</td>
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
<style>
.tjlms_lesson_screen #sbox-btn-close{
display: none;
}
</style>
