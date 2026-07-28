<?php
/**
 * @package     Joomla.Site
 * @subpackage  com_users
 *
 * @copyright   Copyright (C) 2005 - 2020 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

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
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

HTMLHelper::script('media/com_tjlogin/dist/app.min.js');
HTMLHelper::stylesheet('media/com_tjlogin/dist/app.css');
$doc = Factory::getDocument();
$doc->addScriptDeclaration("jQuery(window).on('load',function() { new tjotp.ui.registrationUi('.tjlogin-registration', $this->isPhoneNumber, $this->isEmail); });");

if ($this->isPhoneNumber)
{
	$doc->addScriptDeclaration("window.onload = function() { document.formvalidator.setHandler('mobile', function(value) { var pattern = new RegExp('$this->phoneRegx'); return pattern.test(value); }); };");
}

?>
<div class="tjlogin-registration registration<?php echo $this->pageclass_sfx; ?>">
	<?php if ($this->params->get('show_page_heading')) : ?>
		<div class="page-header">
			<h1><?php echo $this->escape($this->params->get('page_heading')); ?></h1>
		</div>
	<?php endif; ?>
	<form id="member-registration" action="<?php echo Route::_('index.php?option=com_tjlogin&task=registration.register'); ?>" method="post" class="form-validate form-horizontal well" enctype="multipart/form-data">
		<div class="form-group">
			<div class="col-xs-12 control-label">
				<?php echo $this->form->getLabel('spacer'); ?>
			</div>
			<div class="col-xs-12">
				<?php echo $this->form->getInput('spacer');?>
			</div>
		</div>

		<div class="form-group">
			<div class="col-lg-3 col-md-3 col-sm-3 col-xs-12 control-label">
				<?php echo $this->form->getLabel('name'); ?>
			</div>
			<div class="col-lg-9 col-md-9 col-sm-9 col-xs-12">
				<?php echo $this->form->getInput('name');?>
			</div>
		</div>

		<?php if ($this->showRegistrationFields['username']) { ?>
		<div class="form-group">
			<div class="col-lg-3 col-md-3 col-sm-3 col-xs-12 control-label">
				<?php echo $this->form->getLabel('username'); ?>
			</div>
			<div class="col-lg-9 col-md-9 col-sm-9 col-xs-12">
				<?php echo $this->form->getInput('username');?>
			</div>
		</div>
		<?php } ?>

		<?php if ($this->showRegistrationFields['phonenumber']) { ?>
		<div class="form-group">
			<div class="col-lg-3 col-md-3 col-sm-3 col-xs-12 control-label">
				<?php $this->form->setFieldAttribute('username', 'label','COM_TJLOGIN_PHONE_NUMBER_FIELD'); ?>
				<?php echo $this->form->getLabel('username'); ?>
			</div>
			<div class="col-lg-9 col-md-9 col-sm-9 col-xs-12">
				<div class="tjlogin-input-group">
					<?php if ($this->isEditCountrycode) { ?>
							<?php echo JHTML::_('select.genericlist', $this->dialCodeList, 'jform[countrycode]', 'class="tjlogin-select-addon input-group-addon"', 'value', 'text', $this->countryDialcode, 'jform_countrycode' ); ?>
					<?php } else { ?>
						<span class="input-group-addon tjlogin-text-addon"><?php echo $this->countryDialcode; ?></span>
					<?php } ?>
					<?php echo $this->form->getInput('username');?>
				</div>
			</div>
			<div style="clear: both;"></div>
		</div>
		<?php } ?>

		<?php if ($this->showRegistrationFields['password']) { ?>
		<div class="form-group">
			<div class="col-lg-3 col-md-3 col-sm-3 col-xs-12 control-label">
				<?php echo $this->form->getLabel('password1'); ?>
			</div>
			<div class="col-lg-9 col-md-9 col-sm-9 col-xs-12">
				<?php echo $this->form->getInput('password1');?>
			</div>

		</div>
		<div class="form-group">
			<div class="col-lg-3 col-md-3 col-sm-3 col-xs-12 control-label">
				<?php echo $this->form->getLabel('password2'); ?>
			</div>
			<div class="col-lg-9 col-md-9 col-sm-9 col-xs-12">
				<?php echo $this->form->getInput('password2');?>
			</div>
		</div>
		<?php } ?>

		<?php if ($this->showRegistrationFields['email']) { ?>
		<div class="form-group">
			<div class="col-lg-3 col-md-3 col-sm-3 col-xs-12 control-label">
				<?php echo $this->form->getLabel('email1'); ?>
			</div>
			<div class="col-lg-9 col-md-9 col-sm-9 col-xs-12">
				<?php echo $this->form->getInput('email1');?>
			</div>
		</div>

		<div class="form-group">
			<div class="col-lg-3 col-md-3 col-sm-3 col-xs-12 control-label">
				<?php echo $this->form->getLabel('email2'); ?>
			</div>
			<div class="col-lg-9 col-md-9 col-sm-9 col-xs-12">
				<?php echo $this->form->getInput('email2');?>
			</div>
		</div>
		<?php } ?>

		<div class="form-group">
			<div class="col-lg-3 col-md-3 col-sm-3 col-xs-12 control-label">
				<?php echo $this->form->getLabel('captcha'); ?>
			</div>
			<div class="col-lg-9 col-md-9 col-sm-9 col-xs-12">
				<?php echo $this->form->getInput('captcha');?>
			</div>
		</div>

		<div class="form-group">
			<div class="col-lg-3 col-md-3 col-sm-3 col-xs-12 control-label"></div>
			<div class="col-lg-9 col-md-9 col-sm-9 col-xs-12">
				<button type="submit" class="btn btn-primary validate" id="submit">
					<?php echo Text::_('JREGISTER'); ?>
				</button>

				<a class="btn" href="<?php echo Route::_(''); ?>" title="<?php echo Text::_('JCANCEL'); ?>">
					<?php echo Text::_('JCANCEL'); ?>
				</a>

				<input type="hidden" name="option" value="com_tjlogin" />
				<input type="hidden" name="task" id="task" value="registration.register" />
				<input type="hidden" name="redirect" id="redirect" value="<?php echo Factory::getApplication()->input->get('redirect');?>" />
			</div>
		</div>
		<?php echo JHtml::_('form.token'); ?>
	</form>
</div>
