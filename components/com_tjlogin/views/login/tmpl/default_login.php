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
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;

HTMLHelper::_('behavior.keepalive');
HTMLHelper::_('behavior.formvalidator');

// START TJ TOTP login code
if ($this->showRegistrationFields['phonenumber'])
{
	Text::script('COM_TJLOGIN_RESEND_OTP');
	Text::script('COM_TJLOGIN_SECONDS');
	Text::script('COM_TJLOGIN_RESEND_OTP_MESSAGE');
	Text::script('COM_TJLOGIN_GENERATE_OTP');
	Text::script('COM_TJLOGIN_INVALID_MOBILE_NUMBER');

	HTMLHelper::script('media/com_tjlogin/dist/app.js');
	HTMLHelper::stylesheet('media/com_tjlogin/dist/app.css');

	if ((int) $this->tjlogin_params->get('login_using_otp') === 1)
	{
		$doc = Factory::getDocument();
		$doc->addScriptOptions('defaultCountryCode', $this->defaultCountryCode);
		$doc->addScriptOptions('phoneRegx', $this->phoneRegx);
		$doc->addScriptOptions('otp_resend_time', $this->otp_resend_time);
		$doc->addScriptDeclaration("jQuery(window).on('load',function() { new tjotp.ui.loginUi('.login'); });");
	}
}
// END - TJ TOTP login code
?>
<div class="login<?php echo $this->pageclass_sfx; ?>">
	<?php if ($this->params->get('show_page_heading')) : ?>
		<div class="page-header">
			<h1>
				<?php echo $this->escape($this->params->get('page_heading')); ?>
			</h1>
		</div>
	<?php endif; ?>
	<?php if (($this->params->get('logindescription_show') == 1 && str_replace(' ', '', $this->params->get('login_description')) != '') || $this->params->get('login_image') != '') : ?>
		<div class="login-description">
	<?php endif; ?>
	<?php if ($this->params->get('logindescription_show') == 1) : ?>
		<?php echo $this->params->get('login_description'); ?>
	<?php endif; ?>
	<?php if ($this->params->get('login_image') != '') : ?>
		<img src="<?php echo $this->escape($this->params->get('login_image')); ?>" class="login-image" alt="<?php echo Text::_('COM_TJLOGIN_LOGIN_IMAGE_ALT'); ?>" />
	<?php endif; ?>
	<?php if (($this->params->get('logindescription_show') == 1 && str_replace(' ', '', $this->params->get('login_description')) != '') || $this->params->get('login_image') != '') : ?>
		</div>
	<?php endif; ?>
	<form action="<?php echo Route::_('index.php?option=com_tjlogin&task=user.login'); ?>" method="post" class="form-validate form-horizontal well">
		<fieldset>
			<?php // @TJ - Start ?>
			<?php if ((int) $this->tjlogin_params->get('phonenumber_as_username') === 1) { ?>
				<div class="form-group">
					<div class="col-lg-3 col-md-3 col-sm-3 col-xs-12 control-label">
						<?php $this->form->setFieldAttribute('username', 'label','COM_TJLOGIN_PHONE_NUMBER_FIELD'); ?>
						<?php echo $this->form->getLabel('username'); ?>
					</div>
					<div class="col-lg-9 col-md-9 col-sm-9 col-xs-12">
						<div class="tjlogin-input-group">
						<?php if ((int) $this->tjlogin_params->get('register_edit_countrycode') === 1) { ?>
							<?php echo JHTML::_('select.genericlist', $this->dialCodeList, 'countrycode', 'class="tjlogin-select-addon input-group-addon"', 'value', 'text', $this->defaultCountryCode, 'countrycode' ); ?>
						<?php } else { ?>
							<input type="hidden" id="countrycode" name="countrycode" value="<?php echo $this->defaultCountryCode; ?>">
							<span class="input-group-addon tjlogin-text-addon"><?php echo $this->defaultCountryCode; ?></span>
						<?php } ?>
						<?php echo $this->form->getInput('username');?>
					</div>
					</div>
				</div>
			<?php } else { ?>
				<div class="form-group">
					<div class="col-lg-3 col-md-3 col-sm-3 col-xs-12 control-label">
						<?php echo $this->form->getLabel('username'); ?>
					</div>
					<div class="col-lg-9 col-md-9 col-sm-9 col-xs-12">
						<?php echo $this->form->getInput('username');?>
					</div>
				</div>
			<?php } ?>
			<?php if ((int) $this->tjlogin_params->get('login_using_otp') === 1) { ?>
				<div class="form-group">
					<div class="col-lg-3 col-md-3 col-sm-3 col-xs-12 control-label">
						<?php $this->form->setFieldAttribute( 'password', 'label', Text::_('COM_TJLOGIN_LOGIN_OTP') ); ?>
						<?php echo $this->form->getLabel('password'); ?>
					</div>
					<div class="col-lg-9 col-md-9 col-sm-9 col-xs-12">
						<?php echo $this->form->getInput('password');?>
					</div>
				</div>
			<?php } else { ?>
				<div class="form-group">
					<div class="col-lg-3 col-md-3 col-sm-3 col-xs-12 control-label">
						<?php echo $this->form->getLabel('password'); ?>
					</div>
					<div class="col-lg-9 col-md-9 col-sm-9 col-xs-12">
						<?php echo $this->form->getInput('password');?>
					</div>
				</div>
			<?php } ?>
			<?php // @TJ - End ?>
			<?php if ($this->tfa) : ?>
			<div class="form-group">
				<div class="col-lg-3 col-md-3 col-sm-3 col-xs-12 control-label">
					<?php echo $this->form->getLabel('secretkey'); ?>
				</div>
				<div class="col-lg-9 col-md-9 col-sm-9 col-xs-12">
					<?php echo $this->form->getInput('secretkey');?>
				</div>
			</div>
			<?php endif; ?>

			<?php
			// @TJ - Login using OTP in that case remember me functionality not used
			if (PluginHelper::isEnabled('system', 'remember') && (int) $this->tjlogin_params->get('login_using_otp') !== 1) : ?>
				<div class="form-group">
					<div class="col-sm-offset-3 col-lg-9 col-md-9 col-sm-9 col-xs-12">
						<div class="checkbox">
							<label for="remember">
							  <input id="remember" type="checkbox" name="remember" class="inputbox" value="yes" />
							  <?php echo Text::_('COM_TJLOGIN_LOGIN_REMEMBER_ME'); ?>
							</label>
						</div>
					</div>
				</div>
			<?php endif; ?>
			<div class="form-group">
				<div class="col-lg-3 col-md-3 col-sm-3 col-xs-12 control-label"></div>
				<div class="col-lg-9 col-md-9 col-sm-9 col-xs-12">
					<?php
					$hideLoginBtn = '';
					if ((int) $this->tjlogin_params->get('login_using_otp') === 1) {
						$hideLoginBtn = 'hide';
					?>
					<button type="button" name="generateOtp" id="generateOtp" class="btn btn-primary">
						<?php echo Text::_('COM_TJLOGIN_GENERATE_OTP');?>
					</button>
					<?php } ?>
					<button type="submit" class="btn btn-primary <?php echo $hideLoginBtn;?>">
						<?php echo Text::_('JLOGIN'); ?>
					</button>
					<span id="resendMsg">&nbsp;</span>
					<span class="">
						<a href="javascript:void(0)" id="resend" class="btn btn-success hide"><?php echo Text::_('COM_TJLOGIN_RESEND_OTP'); ?></a>
					</span>
				</div>
			</div>
			<input type="hidden" name="return" value="<?php echo $this->getRedirectUrl(); ?>" />
			<?php echo HTMLHelper::_('form.token'); ?>
		</fieldset>
	</form>
</div>
<div>
	<ul class="nav nav-tabs nav-stacked">
		<?php if ((int) $this->tjlogin_params->get('login_using_otp') !== 1) { ?>
		<li>
			<a href="<?php echo Route::_('index.php?option=com_tjlogin&view=reset'); ?>">
				<?php echo Text::_('COM_TJLOGIN_LOGIN_RESET'); ?>
			</a>
		</li>
		<li>
			<a href="<?php echo Route::_('index.php?option=com_tjlogin&view=remind'); ?>">
				<?php echo Text::_('COM_TJLOGIN_LOGIN_REMIND'); ?>
			</a>
		</li>
		<?php } ?>

		<?php $usersConfig = ComponentHelper::getParams('com_users'); ?>
		<?php if ($usersConfig->get('allowUserRegistration')) : ?>
			<li>
				<a href="<?php echo Route::_('index.php?option=com_tjlogin&view=registration'); ?>">
					<?php echo Text::_('COM_TJLOGIN_LOGIN_REGISTER'); ?>
				</a>
			</li>
		<?php endif; ?>
	</ul>
</div>
