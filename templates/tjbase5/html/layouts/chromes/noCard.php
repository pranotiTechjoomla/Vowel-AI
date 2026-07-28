<?php

/**
 * @package     Joomla.Site
 * @subpackage  Templates.cassiopeia
 *
 * @copyright   (C) 2020 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\Utilities\ArrayHelper;

$module  = $displayData['module'];
$params  = $displayData['params'];
$attribs = $displayData['attribs'];

if ($module->content === null || $module->content === '') {
    return;
}

$moduleClassSfx  = htmlspecialchars($params->get('moduleclass_sfx'));
$moduleId        = $module->id;
$headerTag       = htmlspecialchars($params->get('header_tag', 'h4'));
$headerClass     = htmlspecialchars($params->get('header_class', ''));
if ($module->content)
{
	?>
	<div class="tjbase-module <?php echo $moduleClassSfx;?>" id="tjmod-<?php echo $moduleId ?>">
		<?php
			if ($module->showtitle){
				?>
				<div class="module-header">
					<?php
					echo '<' . $headerTag . ' class="' . $headerClass . '">' . $module->title . '</' . $headerTag . '>';
						?>
				</div>
				<?php
			}?>
			<div class="module-content">
				<?php echo $module->content; ?>
			</div>

	</div>
	<?php
}
