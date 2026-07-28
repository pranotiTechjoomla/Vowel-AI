<?php
/**
 * @package         SCLogin
 * @copyright (c)   2009-2019 by SourceCoast - All Rights Reserved
 * @license         http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 * @version         Release v8.0.6
 * @build-date      2019/02/22
 */

defined('_JEXEC') or die('Restricted access');
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

$lang = JFactory::getLanguage();
$lang->load('registration', JPATH_SITE);
$lang->load('com_users', JPATH_SITE);

$jLoginUrl =  !empty($params->get('url')) ? $params->get('url') : $jLoginUrl;

if (!empty($params->get('url')))
{
	$app 	= JFactory::getApplication();
	$app->setUserState('users.login.form.tjlmsreturn', $jLoginUrl);
}

if ($registerType == "communitybuilder" && file_exists(JPATH_ADMINISTRATOR . '/components/com_comprofiler/plugin.foundation.php'))
    $passwordName = 'passwd';
else
    $passwordName = 'password';

	if ($params->get('showLoginForm'))
	{
    ?>
    <div class="sclogin-joomla-login vertical pl-20 <?php echo $joomlaSpan; ?>">
        <?php
        $action = JRoute::_('index.php', true, $params->get('usesecure'));
        $isCB = false;
        if ($registerType == "communitybuilder" && file_exists(JPATH_ADMINISTRATOR . '/components/com_comprofiler/plugin.foundation.php')) // Use Community Builder's login
        {
            include_once(JPATH_ADMINISTRATOR . '/components/com_comprofiler/plugin.foundation.php');
            require_once(JPATH_ADMINISTRATOR . '/components/com_comprofiler/library/cb/cb.database.php');
            global $_CB_framework;
            $isCB = true;
            $action = $_CB_framework->viewUrl( 'login', true, null, 'html', $params->get('usesecure') );
        }
			
			$navClass = '';
        
			if (!JComponentHelper::getParams('com_users')->get('allowUserRegistration'))
			{
				$navClass = 'loginNav';
			}

        ?>

		<!-- Nav tabs -->
		<div class="row">
		<div class="col-sm-5">
				<div class="logo tjbase-logo text-start mb-10 col-sm-8">
						<a href="/"><img src="<?php echo JURI::root();?>images/New-logo.png" alt="" class="primary-logo img-logo" style="width:100%"></a>
				</div>
		</div>
		<div class="col-sm-7">
			<button type="button" class="btn btn-block py-10 loginBtn me-2" onclick="showTab('panel1')">
					Login Instead?
			</button>
			<?php 
			if(JComponentHelper::getParams('com_users')->get('allowUserRegistration'))
			{
			?>
				<button type="button" class="btn btn-block py-10 registerBtn me-2" onclick="showTab('panel2')">
						Create account?
				</button>
			<?php 
			}
			?>
		</div>
		</div>

		<!-- Tab panels -->
		<div class="tab-content">
			<!--Panel 1-->
			<div class="tab-pane active" id="panel1" role="tabpanel">
				<div class="text-start signin-title pt-30 d-flex"> <h3 class="me-3">Sign In</h3></div>
				<?php if ($params->get('user_intro')): ?>
					<div class="sclogin-desc pretext pb-10 pt-0">
						<?php echo $params->get('user_intro'); ?>
					</div>
				<?php endif; ?>
			
				<form action="<?php echo $action; ?>" method="post" class="col-sm-10" id="sclogin-form<?php echo $module->id; ?>">
					<fieldset class="input-block-level userdata text-start">
						<div class="control-group mt-5" id="form-sclogin-username">
							<div class="controls input-block-level">
								<div class="input-append input-block-level">
									<label>Username</label>
									<input name="username" tabindex="0" <?php echo $params->get('autoFocusUsername') ? 'autofocus' : '';?> class="sclogin-username input-block-level" alt="username" type="text"
											required aria-required="true">
									<?php echo $helper->getForgotUserButton(); ?>
								</div>
							</div>
						</div>
						<div class="control-group" id="form-sclogin-password">
							<div class="controls input-block-level">
								<div class="input-append input-block-level">
								<label>Password</label>
									<input name="<?php echo $passwordName; ?>" tabindex="0" class="sclogin-passwd input-block-level" alt="password" type="password"
										required aria-required="true">
									<?php echo $helper->getForgotPasswordButton(); ?>
								</div>
							</div>
						</div>
			
						<?php if (JPluginHelper::isEnabled('system', 'remember')) :
						if($helper->showRememberMe())
						{?>
							<div class="control-group pt-30 pb-20 text-start" id="form-sclogin-remember">
								<label for="sclogin-remember">
									<input id="sclogin-remember" type="checkbox" name="remember" class="inputbox rememberme" <?php echo $helper->getRememberMeValue();?> alt="Remember Me" />
									<span><?php echo JText::_('JGLOBAL_REMEMBER_ME');?></span>
								</label>
							</div>
						<?php }
						else
						{ ?>
							<input id="sclogin-rememnav-itember" type="hidden" name="remember" class="inputbox" <?php echo $helper->getRememberMeValue();?> alt="Remember Me" />
						<?php }
						endif; ?>
						
						<div class="row">
							<div class="control-group text-center col-sm-6  " id="form-sclogin-submitcreate">
								<button type="submit" name="Submit" class="btn btn-signin toggle-disabled btn-block py-10 <?php if (!$showRegisterLinkInLogin)
								{
									echo 'col-sm-12';
								} ?>"><?php echo JText::_('MOD_SCLOGIN_LOGIN_TJBASE5') ?></button>
								<?php if ($showRegisterLinkInLogin) : ?>
								<?php endif; ?>
							</div>
							
							<div class="forgotlinks text-center col-md-6 pl-30 pr-10">
								<button type="button" class="btn btn-block py-10 needHelpBtn" onclick="showTab('panel3')">
								Need Help?
								</button>
							</div> 
						</div>	
				
						<?php
						if($isCB) // Use Community Builder's login
						{
							echo '<input type="hidden" name="option" value="com_comprofiler" />' . "\n";
							echo '<input type="hidden" name="task" value="login" />' . "\n";
							echo '<input type="hidden" name="op2" value="login" />' . "\n";
							echo '<input type="hidden" name="lang" value="' . $_CB_framework->getCfg('lang') . '" />' . "\n";
							echo '<input type="hidden" name="force_session" value="1" />' . "\n"; // makes sure to create joomla 1.0.11+12 session/bugfix
							echo '<input type="hidden" name="return" value="B:' . base64_encode(cbSef(base64_decode($jLoginUrl))) . '"/>';
							echo cbGetSpoofInputTag('login');
						}
						else
						{
							echo '<input type="hidden" name="option" value="com_users"/>';
							echo '<input type="hidden" name="task" value="user.login"/>';
							echo '<input type="hidden" name="return" value="' . $jLoginUrl . '"/>';
						}
						echo '<input type="hidden" name="mod_id" value="' . $module->id . '"/>';
						echo JHTML::_('form.token');
						?>
					
					</fieldset>
				</form>
			</div>

			<!--Panel 3-->
			<div class="tab-pane pt-20" id="panel3" role="tabpanel">
				<div class="text-start signin-title pt-30 d-flex"><h3 class="me-3">Need Help</h3></div>
				<div class="sclogin-desc pretext pb-30 pt-0">
				<p>Forgot your password or username? Enter your email, and we'll help you recover your account details.</p>
				</div>
				<div class="forgotlinks text-start needhelp-links pb-30">
					<?php echo $helper->getForgotLinks();?>
				</div>
				<div class="sclogin-desc pretext pt-30 pb-30">
					<p>For other queries contact <span style="color:#2C5FE8;">helpdesk@email.com</span></p>
				</div>	
				<div class="goback pt-30">
					<a class="btn btn-goback" href="<?php echo JURI::root();?>"> Go Back</a>
				</div>
			</div>

			<?php 
			if (JComponentHelper::getParams('com_users')->get('allowUserRegistration'))
			{?>
				<!--Panel 2-->
				<div class="tab-pane" id="panel2" role="tabpanel">
				
					<div class="text-start signin-title pt-30 d-flex"><h3 class="me-3">Create Account</h3></div>
						<?php if ($params->get('user_intro')): ?>
							<div class="sclogin-desc pretext pb-10 pt-0">
								<?php echo $params->get('user_intro'); ?>
							</div>
						<?php endif; ?>
						<?php


							JForm::addFormPath(JPATH_SITE . '/components/com_users/forms');
							JForm::addFieldPath(JPATH_SITE . '/components/com_users/fields');

							//require_once JPATH_SITE . '/components/com_users/models/registration.php';
							//$model     = JModelLegacy::getInstance('registration', 'UsersModel');

							$model = BaseDatabaseModel::getInstance('Registration', 'UsersModel');
							$form = $model->getForm();

						?>
						<form id="member-registration" action="<?php echo JRoute::_('index.php?option=com_user'); ?>" method="post" class="form-validate span10 text-start" enctype="multipart/form-data">
								<?php foreach ($form->getFieldsets() as $fieldset): // Iterate through the form fieldsets and display each one.?>
									<?php $fields = $form->getFieldset($fieldset->name);?>
									<?php if (count($fields)):?>
										<?php foreach ($fields as $field) :// Iterate through the fields in the set and display them.?>
											<?php $field->hint = $field->getAttribute('label'); ?>
											<?php if ($field->hidden):// If the field is hidden, just display the input.?>
												<?php echo $field->input;?>
											<?php else:?>
												<div class="form-group">
													<div class="">
														<?php echo $field->label; ?>
													</div>
													<?php if (!$field->required && $field->type != 'Spacer') : ?>
														<!-- <span class="optional"><?php echo JText::_('COM_USERS_OPTIONAL');?></span> -->
													<?php endif; ?>
													<div class="group-control">
												<div class="<?php echo 'fa_' .$field->getAttribute('name');?>">
													<?php echo $field->input;?>
												</div>
												</div>
											</div>
										<?php endif;?>
									<?php endforeach;?>
								<?php endif;?>
							<?php endforeach;?>

							<div class="form-group text-center text-center col-md-6 pl-0 pt-30">
								<button type="button" onclick="Joomla.submitbutton('registration.register')" class="btn  btn toggle-disabled-register btn-registration btn-block py-10 validate">
									<?php echo JText::_('JREGISTER_SIGN_UP'); ?>
								</button>
								<input type="hidden" name="option" value="com_users" />
								<input type="hidden" name="task" value="" />
								<input type="hidden" name="return" value="<?php echo $jLoginUrl; ?>"/>
							</div>
							<?php echo JHtml::_('form.token');?>
						</form>
				</div>
				<?php
			}
			?>


		</div>
    </div>
	<?php
	}?>

<script type="text/javascript">
	Joomla.submitbutton = function(task)
	{
		if (document.getElementById('member-registration') && autoFill())
		{
			Joomla.submitform(task, document.getElementById('member-registration'));

		}
	}

	function autoFill()
	{
		var email = jQuery('#jform_email1').val();
		var password = jQuery('#jform_password1').val();
		jQuery('#jform_username').val(email);
		jQuery('#jform_email2').val(email);
		jQuery('#jform_password2').val(password);

		return true;
	}
</script>

<script type="text/javascript">

	jQuery(document).ready(function() {
		let disabled = true;
		jQuery(document).on('change keyup', '.input-block-level', function() {
		
			const value1 = jQuery('.sclogin-username').val();
			const value2 = jQuery('.sclogin-passwd').val();
			
			// Check if both fields are non-empty
			if (value1.trim() !== '' && value2.trim() !== '') {
				disabled = false;
			}
			else
			{
				disabled = true;
			}
			// alert(disabled);
			// Enable or disable the button based on the inputs
			jQuery('.toggle-disabled').prop("disabled", disabled);
		});

		jQuery('.toggle-disabled').prop("disabled", disabled);
	});
</script>
<script type="text/javascript">
	jQuery(document).ready(function() { 
		let disabled = true;
		jQuery(document).on('change keyup', '.required', function() {
		
			let value1 = jQuery('#jform_name').val();
			let value2 = jQuery('#jform_password1').val();
			let value3 = jQuery('#jform_email1').val();
			
		if ((value1.trim() !='') && (value2.trim() !='') && (value3.trim() !=''))
			{
				disabled = false
			}

			// Enable or disable the button based on the inputs
			jQuery('.toggle-disabled-register').prop("disabled", disabled);
		});

		jQuery('.toggle-disabled-register').prop("disabled", disabled);
	});
</script>
<script type="text/javascript">
	function showTab(tabId) {
		// Hide all tabs
		jQuery('.tab-pane').removeClass('active');

		// Activate the selected tab
		jQuery('#' + tabId).addClass('active');

		// Hide other buttons or sections dynamically (optional, if needed)
		if (tabId === 'panel1') {
			console.log("Login tab activated");
			jQuery('.nav-tabs .nav-item:has([href="#panel1"])').show();
			jQuery('.register-tab, .need-help-tab, .register_li, .need_help_li, .loginBtn').addClass('d-none');
			jQuery('.lofin-tab, .login_li, .registerBtn, .needHelpBtn').removeClass('d-none');
			jQuery('.login_li').addClass('active');
			jQuery('.register_li, .need_help_li').removeClass('active');
		} else if (tabId === 'panel2') {
			console.log("Register tab activated");
			jQuery('.nav-tabs .nav-item:has([href="#panel2"])').show();
			jQuery('#panel2').addClass('active').siblings().removeClass('active');
			jQuery('.register-tab, .need-help-tab, .login_li, .need_help_li, .registerBtn').addClass('d-none');
			jQuery('.register-tab, .register_li, .needHelpBtn, .loginBtn').removeClass('d-none');
			jQuery('.register_li').addClass('active');
			jQuery('.login_li, .need_help_li').removeClass('active');
		} else if (tabId === 'panel3') {
			console.log("Need Help tab activated");
			jQuery('.nav-tabs .nav-item:has([href="#panel3"])').show();
			jQuery('.register-tab, .login-tab, .register_li, .login_li, .needHelpBtn,.registerBtn').addClass('d-none');
			jQuery('.need-help-tab, .need_help_li, .loginBtn ').removeClass('d-none');
			jQuery('.need_help_li').addClass('active');
			jQuery('.login_li, .register_li').removeClass('active');
		}
	}

	jQuery(document).ready(function() {
		// Hide Register and Need Help tabs if on the login page
		if (jQuery('#panel1').hasClass('active')) {
			jQuery('.nav-tabs .nav-item:has([href="#panel1"])').show();
			jQuery('.register-tab, .need-help-tab, .register_li, .need_help_li, .loginBtn').addClass('d-none');
			jQuery('.lofin-tab, .login_li, .registerBtn, .needHelpBtn').removeClass('d-none');
			jQuery('.login_li').addClass('active');
			jQuery('.register_li, .need_help_li').removeClass('active');
		}
	});
</script>