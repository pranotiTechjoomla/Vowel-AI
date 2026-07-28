<?php
/**
 * @package     Joomla.Site
 * @subpackage  com_users
 *
 * @copyright   Copyright (C) 2005 - 2015 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Helper\ModuleHelper;

$modules = ModuleHelper::getModules('leftside-coverpage');

/** @var Joomla\CMS\WebAsset\WebAssetManager $wa */
$wa = $this->document->getWebAssetManager();
$wa->useScript('keepalive')
    ->useScript('form.validate');
?>
<div class="row g-0">
<div class="col-sm-7">
		<?php foreach ($modules as $module) {
    		echo ModuleHelper::renderModule($module);
		} ?>
	</div>
   <div class="col-sm-5 forgot-form">
          <div class="row">
		      <div class="col-sm-5">
                <div class="logo tjbase-logo text-left mb-10 col-sm-8 pb-30">
					<a href="/"><img src="<?php echo JURI::root();?>images/New-logo.png" alt="" class="primary-logo img-logo" style="width:100%;"></a>
				 </div>
				</div>
                <div class="col-sm-7 pt-20 pl-0">
                   <a class="nav-link top-goback-link"  href="<?php echo JURI::root();?>" role="tab"><i class="mr-1"></i>
                    Login</a>
                </div>
          </div> 
		  <div class="text-left signin-title pt-30"> <h3>Reset Password</h3></div>
		<div class="sclogin-desc pretext pb-30 pt-0">
		   <p>Enter the registered email address to receive a verification code..</p>
		</div>
		<div class="reset-confirm<?php echo $this->pageclass_sfx?>">
			
			<?php if ($this->params->get('show_page_heading')) : ?>
				<h1>
					<?php echo $this->escape($this->params->get('page_heading')); ?>
				</h1>
			<?php endif; ?>

			<form action="<?php echo JRoute::_('index.php?option=com_users&task=reset.confirm'); ?>" method="post" class="form-validate col-sm-10">
				<?php foreach ($this->form->getFieldsets() as $fieldset) : ?>
					<!-- <p><?php echo JText::_($fieldset->label); ?></p> -->
					<?php foreach ($this->form->getFieldset($fieldset->name) as $name => $field) : ?>
						<div class="form-group">
							<?php echo $field->label; ?>
							<div class="group-control reset-input">
								<?php echo $field->input; ?>
							</div>
						</div>
					<?php endforeach; ?>
				<?php endforeach; ?>

				<div class="form-group pt-30">
					<button type="submit" class="btn btn-primary forgot-btn validate"><?php echo JText::_('JSUBMIT'); ?></button>
				</div>
				<?php echo HTMLHelper::_('form.token'); ?>
			</form>

		</div>
	</div>
</div>
