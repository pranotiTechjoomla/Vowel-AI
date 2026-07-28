<?php
/**
 * @version    CVS: 1.0.0
 * @package    Com_Tjlogin
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */
defined('_JEXEC') or die;
JHtml::_('behavior.keepalive');
JHtml::_('behavior.formvalidator');

use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Factory;

?>
<div class="tjlogin-registration activation-step<?php echo $this->pageclass_sfx; ?>">
	<?php if ($this->params->get('show_page_heading')) : ?>
		<div class="page-header">
			<h1><?php echo $this->escape($this->params->get('page_heading')); ?></h1>
		</div>
	<?php endif; ?>
	<form id="member-registration-activation" action="<?php echo Route::_('index.php?option=com_tjlogin&task=registration.activate&activationVia=otp'); ?>" method="post" class="form-validate  well" enctype="multipart/form-data">
		<div class="control-group">
			<div class="control-label?>">
				<?php echo Text::_('COM_TJLOGIN_ACTIVATION_LABEL'); ?>
			</div>
			<div class="controls">
				<input type="text" name="token" id="token" value="" />
			</div>
		</div>
		<div class="control-group">
			<div class="controls">
				<button type="submit" class="btn btn-primary validate" id="submit">
					<?php echo Text::_('COM_TJLOGIN_ACTIVATION_BUTTON'); ?>
				</button>

				<input type="hidden" name="option" value="com_tjlogin" />
				<input type="hidden" name="task" id="task" value="registration.activate" />
				<input type="hidden" name="activationVia" id="activationVia" value="otp" />
				<input type="hidden" name="redirect" id="redirect" value="<?php echo Factory::getApplication()->input->get('redirect');?>" />
			</div>
		</div>
		<?php echo JHtml::_('form.token'); ?>
	</form>
</div>
