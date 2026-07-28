<?php
/**
 * @version    CVS: 1.0.0
 * @package    Com_Multiagency
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2017 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */
// No direct access
defined('_JEXEC') or die;

JHtml::addIncludePath(JPATH_COMPONENT . '/helpers/html');

use Joomla\CMS\Language\Text;

JHtml::_('bootstrap.tooltip');
JHtml::_('behavior.multiselect');
JHtml::_('formbehavior.chosen', 'select');
jimport( 'joomla.html.html.select' );

// User srach by organisation
$mainframe                = JFactory::getApplication();
$search_organisationuser = $mainframe->getUserStateFromRequest('.filter_user_search', 'filter_user_search');

$user       = JFactory::getUser();
$userId     = $user->get('id');
$this->isSuperAdmin = $user->authorise('core.admin');
$listOrder  = $this->state->get('list.ordering');
$listDirn   = $this->state->get('list.direction');
$canCreate  = $user->authorise('core.create', 'com_multiagency');
$canEdit    = $user->authorise('core.edit', 'com_multiagency');
$canCheckin = $user->authorise('core.manage', 'com_multiagency');
$canChange  = $user->authorise('core.edit.state', 'com_multiagency');
$canDelete  = $user->authorise('core.delete', 'com_multiagency');

require_once JPATH_SITE . '/components/com_multiagency/views/users/tmpl/default_import.php';
$this->loadTemplate('import');

?>
<script type="text/javascript">
		var nonvalid_extension = "<?php echo JText::_('COM_USER_UPLOAD_EXTENSION_ERROR');?>"
 </script>


<div class="tj-page">
<div class ="row">
	<div class="col-xs-12">
		<legend><?php echo JText::_('COM_MULTIAGENCY_USERS'); ?></legend>
	</div>
	<div class="col-xs-12">
		<form action="<?php echo JRoute::_('index.php?option=com_multiagency&view=users'); ?>" method="post" name="adminForm" id="adminForm">

		<div id="filter-bar1" class="row">
			<div class="col-xs-12 col-sm-7">
				<div class="filter-search input-group">
					<!--<label for="filter_search" class="element-invisible">
						<?php echo JText::_('JSEARCH_FILTER');?>
					</label>-->
					<input class=" input-medium" type="text" name="filter_user_search" id="filter_user_search" placeholder="<?php echo JText::_('JSEARCH_FILTER'); ?>" value="<?php echo $search_organisationuser;?>" title="<?php echo JText::_('JSEARCH_FILTER'); ?>" />
					<button class="btn btn-primary marginr5" type="submit" title="<?php echo JText::_('JSEARCH_FILTER_SUBMIT'); ?>">
						<i class="icon-search"></i>
					</button>
					<a href="<?php echo JRoute::_('index.php?option=com_multiagency&view=users', false); ?>">
						<button class="btn btn-danger" id="clear-search-button" type="button" title="<?php echo JText::_('JSEARCH_FILTER_CLEAR'); ?>">
						<?php echo JText::_('COM_MULTIAGENCY_SEARCH_FILTER_CLEAR'); ?>
						</button>
					</a>
				</div>
			</div>

			<?php if ($this->isSuperAdmin) {?>
				<div class="col-xs-12 col-sm-1">
					<div class="btn-group ">
						<?php echo JHTML::_('select.genericlist', $this->orgListArray,'filter_org_search', 'class="inputbox" onChange="jQuery(\'#adminForm\').submit();"', 'value', 'text', $this->orgsearch, $disable = false);?>
					</div>
				</div>
				<?php }?>

			<div class="col-xs-6 col-sm-2">
				<?php if ($canCreate) : ?>
				<a data-toggle="modal" href="#import" >
					<button type="button" class="btn btn-primary size-bt">
						<span class="fa fa-upload"></span> &nbsp;
						<?php echo JText::_('COM_USER_ENROL_IMPORT_CSV'); ?>
					</button>
				</a>
				<?php endif; ?>
			</div>

			<div class="col-xs-12 col-sm-2 text-right">
				<?php if ($canCreate) : ?>
					<a href="<?php echo JRoute::_('index.php?option=com_multiagency&task=userform.edit&id=0', false, 0); ?>" class="btn btn-success">
						<?php echo JText::_('COM_MULTIAGENCY_ADD_USER'); ?>
					</a>
				<?php endif; ?>
			</div>

			<div class="col-xs-6 col-sm-1 pull-right">
				<?php echo $this->pagination->getLimitBox(); ?>
			</div>
		</div>
	</div>
	<div class="col-xs-12">
		<?php // Check if record is present
		if ($this->items)
		{ ?>
			<table class="table table-striped" id="userList">
				<thead>
					<tr>
						<?php if (isset($this->items[0]->id)): ?>
							<th width="1%" class="nowrap center hidden-phone">
								<?php echo JHtml::_('grid.sort', 'JGRID_HEADING_ID', 'a.id', $listDirn, $listOrder); ?>
							</th>
						<?php endif; ?>


						<th class=''>
							<?php echo JHtml::_('grid.sort',  'COM_MULTIAGENCY_USERS_NAME', 'a.name', $listDirn, $listOrder); ?>
						</th>


						<th class=''>
							<?php echo JHtml::_('grid.sort',  'COM_MULTIAGENCY_USERS_USER_NAME', 'a.username', $listDirn, $listOrder); ?>
						</th>
						<th class=''>
							<?php echo JHtml::_('grid.sort',  'COM_MULTIAGENCY_USERS_EMAIL', 'a.email', $listDirn, $listOrder); ?>
						</th>
						<th class=''>
							<?php echo Text::_('COM_MULTIAGENCY_FORM_LBL_LICENCE_MULTIAGENCY_ID');?>
						</th>
						<th class=''>
							<?php echo Text::_('COM_MULTIAGENCY_AGENCY_ROLE');?>
						</th>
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
					<?php foreach ($this->items as $i => $item) :
					?>
						<?php $canEdit = $user->authorise('core.edit', 'com_multiagency'); ?>
							<?php if (!$canEdit && $user->authorise('core.edit.own', 'com_multiagency')): ?>
									<?php $canEdit = JFactory::getUser()->id == $item->created_by; ?>
								<?php endif; ?>

							<tr class="row<?php echo $i % 2; ?>">
								<?php if (isset($this->items[0]->id)): ?>
									<td class="center hidden-phone">
										<?php echo (int) $item->id; ?>
									</td>
								<?php endif; ?>

								<?php if (isset($this->items[0]->state)) : ?>
									<?php $class = ($canEdit || $canChange) ? 'active' : 'disabled'; ?>
									<td class="center">
										<?php if ($this->isSuperAdmin || $this->isAdmin)
										{?>
											<a class="<?php echo $class; ?>" href="<?php echo ($canEdit || $canChange) ? JRoute::_('index.php?option=com_multiagency&task=user.publish&id=' . $item->id . '&state=' . (($item->state + 1) % 2), false) : '#'; ?>">
												<?php if ($item->state == 1): ?>
													<i class="fa fa-check"></i>
												<?php else: ?>
													<i class="fa fa-close"></i>
												<?php endif; ?>
											</a>
										 <?php }?>
									</td>
								<?php endif; ?>

								<td>
									<?php echo $item->name; ?>
								</td>

								<td>
									<?php echo $item->username; ?>
								</td>

								<td>
									<?php echo $item->email; ?>
								</td>
								<td>
									<?php echo $item->title; ?>
								</td>
								<td>
									<?php echo $item->role_title; ?>
								</td>

						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php
		} else { ?>
			<div class="alert alert-danger margint20"><?php echo JText::_('COM_MULTIAGENCY_NO_USER_FOUND');?></div>
		<?php }  ?>
		</div>
		<input type="hidden" name="task" value=""/>
		<input type="hidden" name="boxchecked" value="0"/>
		<input type="hidden" name="filter_order" value="<?php echo $listOrder; ?>"/>
		<input type="hidden" name="filter_order_Dir" value="<?php echo $listDirn; ?>"/>
		<?php echo JHtml::_('form.token'); ?>
	</form>
</div>
<script type="text/javascript">
	jQuery(document).ready(function () {
		jQuery('.delete-button').click(deleteItem);
	});

	function deleteItem() {
		var item_id = jQuery(this).attr('data-item-id');
		<?php if($canDelete) : ?>
		if (confirm("<?php echo JText::_('COM_MULTIAGENCY_DELETE_MESSAGE'); ?>")) {
			window.location.href = '<?php echo JRoute::_('index.php?option=com_multiagency&task=userform.remove&id=', false) ?>' + item_id;
		}
		<?php endif; ?>
	}
</script>


