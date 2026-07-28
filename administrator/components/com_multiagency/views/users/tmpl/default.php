<?php
/**
 * @package     Multiagency
 * @subpackage  com_multiagency
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */

// No direct access
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Router\Route;

HTMLHelper::_('bootstrap.tooltip');
HTMLHelper::_('behavior.multiselect');
HTMLHelper::_('formbehavior.chosen', 'select');
HTMLHelper::_('jquery.token');

$listOrder           = $this->state->get('list.ordering');
$listDirn            = $this->state->get('list.direction');

require_once JPATH_SITE . '/components/com_multiagency/views/users/tmpl/default_import.php';
//~ $this->loadTemplate('import');
?>

<form action="<?php echo Route::_('index.php?option=com_multiagency&view=users'); ?>" method="post"
	name="adminForm" id="adminForm">
	<?php
	if (!empty($this->sidebar)): ?>
		<div id="j-sidebar-container" class="span2">
			<?php echo $this->sidebar; ?>
		</div>
		<div id="j-main-container" class="span10">
	<?php
	else : ?>
		<div id="j-main-container">
	<?php
	endif;

		echo LayoutHelper::render('joomla.searchtools.default', array('view' => $this));

		if (empty($this->items))
		{ ?>
			<div class="alert alert-info "><?php echo Text::_('COM_MULTIAGENCY_NODATA_FOUND');?></div>
		<?php
			return;
		} ?>
			<div class="table-responsive">
			<table class="table table-striped tjlms-order-table" id="orders">
				<thead>
					<tr>
						<th  class="">
							<input type="checkbox" name="checkall-toggle" value=""
							title="<?php echo Text::_('JGLOBAL_CHECK_ALL'); ?>"
							onclick="Joomla.checkAll(this)"/>
						</th>
						<th class="">
							<?php echo HTMLHelper::_('grid.sort', 'COM_MULTIAGENCY_USERS_NAME', 'a.username', $listDirn, $listOrder);?>
						</th>
						<th class="">
							<?php echo HTMLHelper::_('grid.sort', 'COM_MULTIAGENCY_USERS_EMAIL', 'a.email', $listDirn, $listOrder); ?>
						</th>

						<th  class="">
							<?php echo HTMLHelper::_('grid.sort', Text::_("COM_MULTIAGENCY_USERS_ALLOCATED_AGENCY"), 'm.title', $listDirn, $listOrder);?>
						</th>
						<th  class="">
							<?php echo HTMLHelper::_('grid.sort', Text::_("COM_MULTIAGENCY_AGENCY_ROLE"), 'role_name', $listDirn, $listOrder);?>
						</th>

						</tr>
				</thead>

				<tbody>
					<?php
					$i=0;

					foreach ($this->items as $user)
					{
						?>
						<tr>
							<td class="">
								<?php echo HTMLHelper::_('grid.id', $i, $user->id); ?>
							</td>

							<td class="">
							<a href="<?php echo 'index.php?option=com_multiagency&task=user.edit&id=' . $user->id ?>" type="button">
									<?php echo $this->escape($user->name, ENT_COMPAT, 'UTF-8'); ?></a>
							</td>
							<td class="">
								<?php echo $this->escape($user->email, ENT_COMPAT, 'UTF-8'); ?>
							</td>
							<td class="">
								<?php echo $this->escape($user->title, ENT_COMPAT, 'UTF-8'); ?>
							</td>
							<td class="">
								<?php echo $this->escape($user->role_name, ENT_COMPAT, 'UTF-8'); ?>
							</td>
						<?php
						$i++;
					}
					?>
				</tbody>

				<tfoot>
					<tr>
						<td colspan="<?php echo isset($this->items[0]) ? count(get_object_vars($this->items[0])) : 10; ?>">
							<?php echo $this->pagination->getListFooter(); ?>
						</td>
					</tr>
				</tfoot>
			</table>
			</div>
			<input type="hidden" name="task" value=""/>
			<input type="hidden" name="boxchecked" value="0"/>
			<input type="hidden" name="id" id='id' value="" />
			<input type="hidden" name="processor" id='processor'  value="" />
			<input type="hidden" name="filter_order" value="<?php echo $listOrder; ?>"/>
			<input type="hidden" name="filter_order_Dir" value="<?php echo $listDirn; ?>"/>

			<?php echo HTMLHelper::_('form.token'); ?>
</form>
