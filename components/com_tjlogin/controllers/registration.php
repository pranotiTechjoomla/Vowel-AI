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
 * @copyright  Copyright (C) 2005 - 2020 Open Source Matters, Inc. All rights reserved.
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */

defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\User\UserHelper;

JLoader::register('TjloginController', JPATH_COMPONENT . '/controller.php');
require_once JPATH_SITE . '/components/com_tjlogin/helpers/configs.php';

/**
 * Registration controller class for TJlogin Users.
 *
 * @since  1.6
 */
class TjloginControllerRegistration extends TjloginController
{
	protected $params_tjlogin;

	protected $login_using_otp;

	protected $auto_login;

	protected $phonenumber_as_username;

	protected $country_dialcode;

	protected $login_using_password;

	protected $get_redirect_url;

	protected $app;

	protected $configsHelper;

	/**
	 * Constructor.
	 *
	 * @param   array  $config  An optional associative array of configuration settings.
	 * Recognized key values include 'name', 'default_task', 'model_path', and
	 * 'view_path' (this list is not meant to be comprehensive).
	 *
	 * @since   3.0.1
	 */
	public function __construct($config = array())
	{
		$this->app = Factory::getApplication();

		// @TJ - Get tjlogin component params
		$this->params_tjlogin = ComponentHelper::getParams('com_tjlogin');
		$this->login_using_otp = (int) $this->params_tjlogin->get('login_using_otp', '0');
		$this->auto_login = (int) $this->params_tjlogin->get('auto_login', '0');
		$this->phonenumber_as_username = (int) $this->params_tjlogin->get('phonenumber_as_username', '0');
		$this->country_dialcode = $this->params_tjlogin->get('default_country_dialcode', '+91');
		$this->login_using_password = (int) $this->params_tjlogin->get('login_using_password', '1');

		// @TJ - Get base encoded redirect URL
		$this->get_redirect_url = $this->app->input->post->get('redirect') ? base64_decode($this->app->input->post->get('redirect')) : '';

		// @TJ - Config Helper
		$this->configsHelper = new TjloginHelpersConfigs;

		parent::__construct($config);
	}

	/**
	 * Method to activate a user.
	 *
	 * @return  boolean  True on success, false on failure.
	 *
	 * @since   1.6
	 */
	public function activate()
	{
		$user  	 = Factory::getUser();
		$input 	 = Factory::getApplication()->input;
		$uParams = ComponentHelper::getParams('com_users');

		// @TJ - this data get from otpactivation layout
		$activationVia = $input->get('activationVia');

		// Check for admin activation. Don't allow non-super-admin to delete a super admin
		if ($uParams->get('useractivation') != 2 && $user->get('id'))
		{
			$this->setRedirect('index.php');

			return true;
		}

		// If user registration or account activation is disabled, throw a 403.
		if ((int) $uParams->get('useractivation') === 0 || (int) $uParams->get('allowUserRegistration') === 0)
		{
			throw new Exception(Text::_('JLIB_APPLICATION_ERROR_ACCESS_FORBIDDEN'), 403);
		}

		$model = $this->getModel('Registration', 'TjloginModel');

		$token = $input->getAlnum('token');

		// @TJ - Check if token is not coming via OTP
		if ($activationVia !== 'otp')
		{
			// Check that the token is in a valid format.
			if ($token === null || strlen($token) !== 32)
			{
				throw new Exception(Text::_('JINVALID_TOKEN'), 403);
			}
		}

		// Get the User ID
		$userIdToActivate = $model->getUserIdFromToken($token);

		if (!$userIdToActivate)
		{
			if ($activationVia !== 'otp')
			{
				throw new Exception(Text::_('COM_TJLOGIN_ACTIVATION_TOKEN_NOT_FOUND'), 403);
			}
			else
			{
				$redirect = base64_encode($this->get_redirect_url);
				$this->setMessage(Text::_('COM_TJLOGIN_REGISTRATION_INVALID_TOKEN'));
				$this->setRedirect(Route::_('index.php?option=com_tjlogin&view=registration&layout=otpactivate&redirect=' . $redirect, false));

				return false;
			}
		}

		// Get the user we want to activate
		$userToActivate = Factory::getUser($userIdToActivate);

		// Admin activation is on and admin is activating the account
		if (($uParams->get('useractivation') == 2) && $userToActivate->getParam('activate', 0))
		{
			// If a user admin is not logged in, redirect them to the login page with an error message
			if (!$user->authorise('core.create', 'com_users') || !$user->authorise('core.manage', 'com_users'))
			{
				$activationUrl = 'index.php?option=com_tjlogin&task=registration.activate&token=' . $token;
				$loginUrl      = 'index.php?option=com_tjlogin&view=login&return=' . base64_encode($activationUrl);

				// In case we still run into this in the second step the user does not have the right permissions
				$message = Text::_('COM_TJLOGIN_REGISTRATION_ACL_ADMIN_ACTIVATION_PERMISSIONS');

				// When we are not logged in we should login
				if ($user->guest)
				{
					$message = Text::_('COM_TJLOGIN_REGISTRATION_ACL_ADMIN_ACTIVATION');
				}

				$this->setMessage($message);
				$this->setRedirect(Route::_($loginUrl, false));

				return false;
			}
		}

		// Attempt to activate the user.
		$return = $model->activate($token);

		// Check for errors.
		if ($return === false)
		{
			// Redirect back to the home page.
			$this->setMessage(Text::sprintf('COM_TJLOGIN_REGISTRATION_SAVE_FAILED', $model->getError()), 'error');
			$this->setRedirect('index.php');

			return false;
		}

		$useractivation = (int) $uParams->get('useractivation');

		// @TJ - Depending upon fields config return the activation message
		$returnMsg = $this->configsHelper->getActivationSuccessMsg();

		// Redirect to the login screen.
		if ($useractivation === 0)
		{
			$this->setMessage(Text::_('COM_TJLOGIN_REGISTRATION_SAVE_SUCCESS'));
			$this->setRedirect(Route::_('index.php?option=com_tjlogin&view=login', false));
		}
		elseif ($useractivation == 1)
		{
			// @TJ Start - manage redirect url and messages depending up on auto login config
			$returnAutoLogin = array();

			if ($this->auto_login === 1)
			{
				// @TJ - if auto login enable
				$returnAutoLogin = $model->autoLogin($return);
			}

			$returnMsg = $returnAutoLogin['message'] ? $returnAutoLogin['message'] : $returnMsg;
			$returnUrl = Route::_('index.php?option=com_tjlogin&view=login', false);
			$returnUrl = $returnAutoLogin['returnUrl'] ? $returnAutoLogin['returnUrl'] : $returnUrl;

			if ($activationVia !== 'otp')
			{
				// @TJ - If registration / login using email and username then url redirect param use here
				$redirectUrlFromActivationEmail = base64_decode($input->getAlnum('redirect'));
				$returnUrl = $redirectUrlFromActivationEmail ? $redirectUrlFromActivationEmail : $returnUrl;
			}
			else
			{
				$returnUrl = $this->get_redirect_url ? Route::_($this->get_redirect_url, false) : $returnUrl;
			}

			// @TJ End - manage redirect url and messages depending up on auto login config

			$this->setMessage($returnMsg);
			$this->setRedirect($returnUrl);
		}
		elseif ($return->getParam('activate'))
		{
			if ($this->login_using_otp === 1)
			{
				// @TJ - Change message if user loging using otp
				$this->setMessage(Text::_('COM_TJLOGIN_REGISTRATION_VERIFY_SUCCESS_VIA_PHONENUMBER'));
			}
			else
			{
				$this->setMessage(Text::_('COM_TJLOGIN_REGISTRATION_VERIFY_SUCCESS'));
			}

			$this->setRedirect(Route::_('index.php?option=com_tjlogin&view=registration&layout=complete', false));
		}
		else
		{
			$this->setMessage(Text::_('COM_TJLOGIN_REGISTRATION_ADMINACTIVATE_SUCCESS'));
			$this->setRedirect(Route::_('index.php?option=com_tjlogin&view=registration&layout=complete', false));
		}

		return true;
	}

	/**
	 * Method to register a user.
	 *
	 * @return  boolean  True on success, false on failure.
	 *
	 * @since   1.6
	 */
	public function register()
	{
		// Check for request forgeries.
		$this->checkToken();

		// If registration is disabled - Redirect to login page.
		if ((int) ComponentHelper::getParams('com_users')->get('allowUserRegistration') === 0)
		{
			$this->setRedirect(Route::_('index.php?option=com_tjlogin&view=login', false));

			return false;
		}

		$app   = Factory::getApplication();
		$model = $this->getModel('Registration', 'TjloginModel');

		// Get the user data.
		$requestData = $this->input->post->get('jform', array(), 'array');

		// @TJ - Phone number save with country dial code in database
		if ($this->phonenumber_as_username === 1)
		{
			$country_dialcode = $requestData['countrycode'] ? $requestData['countrycode'] : $this->country_dialcode;
			$requestData['username'] = $country_dialcode . $requestData['username'];
		}

		// @TJ- Start registration fields server side validation
		$getServerSideValidConfigs = $this->configsHelper->getServerSideValidConfigs();

		/** As per hide show fields on registration form,
		 * if fields are hidden on the form then bydefult we will assign value.
		 */
		foreach ($getServerSideValidConfigs as $key => $value)
		{
			if ($key == 'email' && $requestData['email1'] == '')
			{
				/** @TJ - If email is empty then we are createing dummy email id using username.
				 * But, If username is already present in system then Joomla return two error messages.
				 * 1. The mobile number you entered is not available. Please enter another mobile number.
				 * 2. The email address you entered is already in use. Please enter another email address.
				 * Here, we don't want to show 2nd messages. for that we are appending some randam string to username.
				 * eg - userxyz_ahgd23@localhost.com
				 */

				$requestData['email1'] = str_replace('{username}', $requestData['username'] . '_' . UserHelper::genRandomPassword(), $value);
				$requestData['email2'] = $requestData['email1'];
			}

			if ($key == 'username')
			{
				$requestData['username'] = $requestData['email1'];
			}

			if ($key == 'password')
			{
				$requestData['password1'] = UserHelper::genRandomPassword();
				$requestData['password2'] = $requestData['password1'];
			}
		}

		// @TJ - End registration fields server side validation

		// Validate the posted data.
		$form = $model->getForm();

		if (!$form)
		{
			throw new Exception($model->getError(), 500);
		}

		$data = $model->validate($form, $requestData);

		// Check for validation errors.
		if ($data === false)
		{
			// Get the validation messages.
			$errors = $model->getErrors();

			// Push up to three validation messages out to the user.
			for ($i = 0, $n = count($errors); $i < $n && $i < 3; $i++)
			{
				if ($errors[$i] instanceof Exception)
				{
					$app->enqueueMessage($errors[$i]->getMessage(), 'error');
				}
				else
				{
					$app->enqueueMessage($errors[$i], 'error');
				}
			}

			// Save the data in the session.
			$app->setUserState('com_tjlogin.registration.data', $requestData);

			// Redirect back to the registration screen.
			$this->setRedirect(Route::_('index.php?option=com_tjlogin&view=registration', false));

			return false;
		}

		// Attempt to save the data.
		$return = $model->register($data);

		// Check for errors.
		if ($return === false)
		{
			// Save the data in the session.
			$app->setUserState('com_tjlogin.registration.data', $data);

			// Redirect back to the edit screen.
			$this->setMessage($model->getError(), 'error');
			$this->setRedirect(Route::_('index.php?option=com_tjlogin&view=registration', false));

			return false;
		}

		// Flush the data from the session.
		$app->setUserState('com_tjlogin.registration.data', null);

		// Redirect to the profile screen.
		if ($return === 'adminactivate')
		{
			$this->setMessage(Text::_('COM_TJLOGIN_REGISTRATION_COMPLETE_VERIFY'));
			$this->setRedirect(Route::_('index.php?option=com_tjlogin&view=registration&layout=complete', false));
		}
		elseif ($return === 'useractivate')
		{
			$this->setMessage(Text::_('COM_TJLOGIN_REGISTRATION_COMPLETE_ACTIVATE'));
			$this->setRedirect(Route::_('index.php?option=com_tjlogin&view=registration&layout=complete', false));
		}

		// @TJ - Change registration complete message if account acitvate via SMS / OTP
		elseif ($return === 'otpactivate')
		{
			$forceRedirectUrl = $app->input->post->get('redirect');
			$this->setMessage(Text::_('COM_TJLOGIN_REGISTRATION_COMPLETE_OTPACTIVATE'));
			$this->setRedirect(Route::_('index.php?option=com_tjlogin&view=registration&layout=otpactivate&redirect=' . $forceRedirectUrl, false));
		}
		else
		{
			// @TJ Start - manage redirect url and messages depending up on auto login config
			$returnAutoLogin = array();

			if ($this->auto_login === 1)
			{
				$returnAutoLogin = $model->autoLogin(Factory::getUser($return));
			}

			// @TJ - Change set message as per config set
			if ($this->phonenumber_as_username === 1 && $this->login_using_password === 1 && $this->login_using_otp === 1)
			{
				$returnMsg = $returnAutoLogin['message'] ? $returnAutoLogin['message'] : Text::_('COM_TJLOGIN_REGISTRATION_SAVE_SUCCESS_WITH_PASS_OTP');
			}
			elseif($this->phonenumber_as_username === 1 && $this->login_using_password === 0 && $this->login_using_otp === 1)
			{
				$returnMsg = $returnAutoLogin['message'] ? $returnAutoLogin['message'] : Text::_('COM_TJLOGIN_REGISTRATION_SAVE_SUCCESS_WITH_OTP');
			}
			else
			{
				$returnMsg = $returnAutoLogin['message'] ? $returnAutoLogin['message'] : Text::_('COM_TJLOGIN_REGISTRATION_SAVE_SUCCESS');
			}

			$returnUrl = Route::_('index.php?option=com_tjlogin&view=login', false);
			$returnUrl = $returnAutoLogin['returnUrl'] ? $returnAutoLogin['returnUrl'] : $returnUrl;
			$returnUrl = $this->get_redirect_url ? Route::_($this->get_redirect_url, false) : $returnUrl;

			// @TJ End - manage redirect url and messages depending up on auto login config

			$this->setMessage($returnMsg);
			$this->setRedirect($returnUrl);
		}

		return true;
	}
}
