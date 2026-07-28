<?php
/**
 * @package         SCLogin
 * @copyright (c)   2009-2019 by SourceCoast - All Rights Reserved
 * @license         http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 * @version         Release v8.0.6
 * @build-date      2019/02/22
 */

defined('_JEXEC') or die('Restricted access');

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

    <div class="sclogin-joomla-login vertical <?php echo $joomlaSpan; ?>">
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
        <ul class="nav nav-tabs <?php echo $navClass; ?>" role="tablist">
          <li class="nav-item active">
            <a class="nav-link" data-toggle="tab" href="#panel1" role="tab"><i class="mr-1"></i>
              Login</a>
          </li>
           <?php if (JComponentHelper::getParams('com_users')->get('allowUserRegistration'))
			{
				?>
			  <li class="nav-item">
				<a class="nav-link" data-toggle="tab" href="#panel2" role="tab"><i class="mr-1"></i>
				  Register</a>
			  </li>
			  <?php
			}
		?>
        </ul>

        <!-- Tab panels -->
        <div class="tab-content">
          <!--Panel 7-->
          <div class="tab-pane active" id="panel1" role="tabpanel">
			<form action="<?php echo $action; ?>" method="post" id="sclogin-form<?php echo $module->id; ?>">
				<fieldset class="input-block-level userdata">
					<div class="control-group mt-5" id="form-sclogin-username">
						<div class="controls input-block-level">
							<div class="fa fa-user input-append input-block-level">
								<input name="username" tabindex="0" <?php echo $params->get('autoFocusUsername') ? 'autofocus' : '';?> class="sclogin-username input-block-level" alt="username" type="text"
									   placeholder="<?php echo JText::_('MOD_SCLOGIN_USERNAME'); ?>" required aria-required="true">
								<?php echo $helper->getForgotUserButton(); ?>
							</div>
						</div>
					</div>
					<div class="control-group" id="form-sclogin-password">
						<div class="controls input-block-level">
							<div class="fa fa-lock input-append input-block-level">
								<input name="<?php echo $passwordName; ?>" tabindex="0" class="sclogin-passwd input-block-level" alt="password" type="password"
									   placeholder="<?php echo JText::_('MOD_SCLOGIN_PASSWORD') ?>" required aria-required="true">
								<?php echo $helper->getForgotPasswordButton(); ?>
							</div>
						</div>
					</div>
					<div class="control-group text-center" id="form-sclogin-submitcreate">
						<button type="submit" name="Submit" class="btn btn-primary btn-block py-10 <?php if (!$showRegisterLinkInLogin)
						{
							echo 'span12';
						} ?>"><?php echo JText::_('MOD_SCLOGIN_LOGIN') ?></button>
						<?php if ($showRegisterLinkInLogin) : ?>

							<a class="btn" href="<?php echo $helper->registerLink; ?>"><?php echo JText::_('MOD_SCLOGIN_REGISTER_FOR_THIS_SITE'); ?></a>

						<?php endif; ?>
					</div>
					<?php if (JPluginHelper::isEnabled('system', 'remember')) :
						if($helper->showRememberMe())
						{?>
							<div class="control-group hidden" id="form-sclogin-remember">
								<label for="sclogin-remember">
									<input id="sclogin-remember" type="checkbox" name="remember" class="inputbox" <?php echo $helper->getRememberMeValue();?> alt="Remember Me" />
									<?php echo JText::_('JGLOBAL_REMEMBER_ME');?>
								</label>
							</div>
						<?php }
						else
						{ ?>
							<input id="sclogin-rememnav-itember" type="hidden" name="remember" class="inputbox" <?php echo $helper->getRememberMeValue();?> alt="Remember Me" />
						<?php }
					endif; ?>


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
						echo '<input type="hidden" name="option" value="com_tjlogin"/>';
						echo '<input type="hidden" name="task" value="user.login"/>';
						echo '<input type="hidden" name="return" value="' . $jLoginUrl . '"/>';
					}
					echo '<input type="hidden" name="mod_id" value="' . $module->id . '"/>';
					echo JHTML::_('form.token');
					?>
					<div class="forgotlinks text-center">
						<?php echo $helper->getForgotLinks();?>
					</div>
				</fieldset>
			</form>
		  </div>

		<?php if (JComponentHelper::getParams('com_users')->get('allowUserRegistration'))
			{
				?>
		  <div class="tab-pane" id="panel2" role="tabpanel">

		  <?php

			// JForm::addFormPath(JPATH_SITE . '/components/com_users/models/forms');

            JForm::addFormPath(JPATH_SITE . '/templates/tjbase5/html/com_users/registration');
			JForm::addFieldPath(JPATH_SITE . '/components/com_users/models/fields');

			require_once JPATH_SITE . '/components/com_users/models/registration.php';
	   		$model     = JModelLegacy::getInstance('registration', 'UsersModel');
			$form = $model->getForm();

		   ?>
		  <form id="member-registration" action="<?php echo JRoute::_('index.php?option=com_tjlogin'); ?>" method="post" class="form-validate" enctype="multipart/form-data">
				<?php foreach ($form->getFieldsets() as $fieldset): // Iterate through the form fieldsets and display each one.?>
					<?php $fields = $form->getFieldset($fieldset->name);?>
					<?php if (count($fields)):?>
						<?php foreach ($fields as $field) :// Iterate through the fields in the set and display them.?>
							<?php $field->hint = $field->getAttribute('label'); ?>
							<?php if ($field->hidden):// If the field is hidden, just display the input.?>
								<?php echo $field->input;?>
							<?php else:?>
								<div class="form-group">
									<div class="hidden">
										<?php echo $field->label; ?>
									</div>
									<?php if (!$field->required && $field->type != 'Spacer') : ?>
										<span class="optional"><?php echo JText::_('COM_USERS_OPTIONAL');?></span>
									<?php endif; ?>
									<div class="group-control">
									<div class="fa fa-user <?php echo 'fa_' .$field->getAttribute('name');?>">
										<?php echo $field->input;?>
									</div>
									</div>
								</div>
							<?php endif;?>
						<?php endforeach;?>
					<?php endif;?>
				<?php endforeach;?>

				<div class="form-group text-center">
					<!-- <button type="submit" class="btn mt-5 btn-primary validate"><?php //echo JText::_('JREGISTER_SIGN_UP');?></button> -->

						<button type="button" onclick="Joomla.submitbutton('registration.register')" class="btn btn-primary btn-block py-10 validate">
						<?php echo JText::_('JREGISTER_SIGN_UP'); ?>
					</button>

<!--
					<a class="btn btn-danger mt-15" href="<?php echo JRoute::_('');?>" title="<?php echo JText::_('JCANCEL');?>"><?php echo JText::_('JCANCEL');?></a>
-->
					<input type="hidden" name="option" value="com_tjlogin" />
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
