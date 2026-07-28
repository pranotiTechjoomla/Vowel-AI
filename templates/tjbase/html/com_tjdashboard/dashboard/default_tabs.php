<?php
/**
 * @package     TJDashboard
 * @subpackage  com_tjdashboard
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Helper\ModuleHelper;

HTMLHelper::_('bootstrap.renderModal', 'a.tjmodal');

$document = Factory::getDocument();
$modules  = ModuleHelper::getModules('vowel-dashbord-tabs');
$renderer = $document->loadRenderer('module');

?>

<div class="<?php echo COM_TJDASHBOARD_WRAPPER_DIV;?>">
	<div class="tabs pt-0">
		<ul class="nav nav-tabs">

		<?php
		foreach ($modules as $key => $module)
		{
		?>
			<li>
				<a href="<?php echo '#' . $module->id; ?>">
				<?php echo $module->title; ?>
				</a>
			</li>
		<?php
		}
		?>
		</ul>
	</div>

	<div class="sections">
		<?php
		foreach ($modules as $key => $module)
		{
			?>
			<section id="<?php echo $module->id; ?>" class="mb-30">
				<?php echo $renderer->render($module, $attribs); ?>
			</section>
			<?php
		}
		?>
	</div>
</div>
