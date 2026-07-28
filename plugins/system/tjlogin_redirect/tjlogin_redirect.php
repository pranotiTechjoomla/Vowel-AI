<?php
/**
 * @package     TJ.Login
 * @subpackage  system.tjlogin_redirect
 *
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */

defined('_JEXEC') or die;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Factory;
use Joomla\CMS\Exception\ExceptionHandler;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Router\Route;
use Joomla\Registry\Registry;
use Joomla\String\StringHelper;

require_once JPATH_SITE . '/components/com_tjlogin/helpers/route.php';
/**
 * Plugin class for tjlogin redirect handling.
 *
 * @since  1.6
 */
class PlgSystemTjlogin_Redirect extends CMSPlugin
{
	/**
	 * Application object.
	 *
	 * @var    JApplicationCms
	 * @since  1.0.0
	 */
	protected $app;

	protected $registrationItemid;

	protected $loginItemid;

	protected $profileItemid;

	protected $remindItemid;

	protected $resendItemid;

	/**
	 * Constructor.
	 *
	 * @param   object  &$subject  The object to observe
	 * @param   array   $config    An optional associative array of configuration settings.
	 *
	 * @since   1.6
	 */
	public function __construct(&$subject, $config)
	{
		parent::__construct($subject, $config);

		$this->app = Factory::getApplication();
		$this->registrationItemid = TjloginHelperRoute::getRegistrationRoute();
		$this->loginItemid = TjloginHelperRoute::getLoginRoute();
		$this->profileItemid = TjloginHelperRoute::getProfileRoute();
		$this->remindItemid = TjloginHelperRoute::getRemindRoute();
		$this->resendItemid = TjloginHelperRoute::getResendRoute();
	}

	/**
	 * Executes before the router
	 *
	 * @return  boolean true or false
	 *
	 * @since  1.0.0
	 */
	public function onAfterRoute()
	{
		// We only process on the front end.
		if (!$this->app->isClient('site'))
		{
			return;
		}

		// ---------------------------- Com Users------------------------------------------

		if ((int) $this->params->get('com_user_redirect') === 1)
		{
			if ((int) $this->params->get('com_user_registration_redirect') === 1)
			{
				// If this is registration from com_users, redirect to the tjlogin registration page.
				if ($this->isJoomlaUserRegistration())
				{
					return $this->app->redirect(Route::_('index.php?option=com_tjlogin&view=registration&Itemid=' . $this->registrationItemid, false));
				}
			}

			if ((int) $this->params->get('com_user_login_redirect') === 1)
			{
				// If this is login from com_users, redirect to the tjlogin login page.
				if ($this->isJoomlaUserLogin())
				{
					return $this->app->redirect(Route::_('index.php?option=com_tjlogin&view=login&Itemid=' . $this->loginItemid, false));
				}
			}

			// If this is remind username from com_users, redirect to the tjlogin remind username page.
			if ($this->isJoomlaUserRemind())
			{
				return $this->app->redirect(Route::_('index.php?option=com_tjlogin&view=remind&Itemid=' . $this->remindItemid, false));
			}

			// If this is reset password from com_users, redirect to the tjlogin reset password page.
			if ($this->isJoomlaUserReset())
			{
				return $this->app->redirect(Route::_('index.php?option=com_tjlogin&view=reset&Itemid=' . $this->resendItemid, false));
			}

			if ((int) $this->params->get('com_user_profile_redirect') === 1)
			{
				// If this is user profile from com_users, redirect to the tjlogin profile page.
				if ($this->isJoomlaUserProfile())
				{
					return $this->app->redirect(Route::_('index.php?option=com_tjlogin&view=profile&Itemid=' . $this->profileItemid, false));
				}
			}
		}

		// ---------------------------- EasySocial------------------------------------------

		if ((int) $this->params->get('es_redirect') === 1)
		{
			if ((int) $this->params->get('es_registration_redirect') === 1)
			{
				// If this is registration from com_easysocial, redirect to the tjlogin registration page.
				if ($this->isESUserRegistration())
				{
					return $this->app->redirect(Route::_('index.php?option=com_tjlogin&view=registration&Itemid=' . $this->registrationItemid, false));
				}
			}

			if ((int) $this->params->get('es_login_redirect') === 1)
			{
				// If this is login from com_easysocial, redirect to the tjlogin login page.
				if ($this->isESUserLogin())
				{
					return $this->app->redirect(Route::_('index.php?option=com_tjlogin&view=login&Itemid=' . $this->loginItemid, false));
				}
			}

			// If this is remind username from com_easysocial, redirect to the tjlogin remind username page.
			if ($this->isJoomlaUserRemind())
			{
				return $this->app->redirect(Route::_('index.php?option=com_tjlogin&view=remind&Itemid=' . $this->remindItemid, false));
			}

			// If this is reset password from com_easysocial, redirect to the tjlogin reset password page.
			if ($this->isESUserReset())
			{
				return $this->app->redirect(Route::_('index.php?option=com_tjlogin&view=reset&Itemid=' . $this->resendItemid, false));
			}

			if ((int) $this->params->get('es_profile_redirect') === 1)
			{
				// If this is user profile from com_easysocial, redirect to the tjlogin profile page.
				if ($this->isESUserProfile())
				{
					return $this->app->redirect(Route::_('index.php?option=com_tjlogin&view=profile&Itemid=' . $this->profileItemid, false));
				}
			}
		}
	}

	/**
	 * Determines if the current access is for Joomla login
	 *
	 * @return  boolean true or false
	 *
	 * @since  1.0.0
	 */
	public function isJoomlaUserLogin()
	{
		$option = $this->app->input->get('option', '', 'default');
		$view = $this->app->input->get('view', '', 'cmd');

		if ($option == 'com_users' && $view == 'login')
		{
			return true;
		}

		return false;
	}

	/**
	 * Determines if the current access is for Joomla registration
	 *
	 * @return  boolean true or false
	 *
	 * @since  1.0.0
	 */
	public function isJoomlaUserRegistration()
	{
		$option = $this->app->input->get('option', '', 'default');
		$view = $this->app->input->get('view', '', 'cmd');

		if ($option == 'com_users' && $view == 'registration')
		{
			return true;
		}

		return false;
	}

	/**
	 * Determines if the current access is for Joomla remind username
	 *
	 * @return  boolean true or false
	 *
	 * @since  1.0.0
	 */
	public function isJoomlaUserRemind()
	{
		$option = $this->app->input->get('option', '', 'default');
		$view = $this->app->input->get('view', '', 'cmd');

		if ($option == 'com_users' && $view == 'remind')
		{
			return true;
		}

		return false;
	}

	/**
	 * Determines if the current access is for Joomla reset password
	 *
	 * @return  boolean true or false
	 *
	 * @since  1.0.0
	 */
	public function isJoomlaUserReset()
	{
		$option = $this->app->input->get('option', '', 'default');
		$view = $this->app->input->get('view', '', 'cmd');

		if ($option == 'com_users' && $view == 'reset')
		{
			return true;
		}

		return false;
	}

	/**
	 * Determines if the current access is for profile
	 *
	 * @return  boolean true or false
	 *
	 * @since  1.0.0
	 */
	public function isJoomlaUserProfile()
	{
		$option = $this->app->input->get('option', '', 'default');
		$view = $this->app->input->get('view', '', 'cmd');

		if ($option == 'com_users' && $view == 'profile')
		{
			return true;
		}

		return false;
	}

	/**
	 * Determines if the current access is for ES login
	 *
	 * @return  boolean true or false
	 *
	 * @since  1.0.0
	 */
	public function isESUserLogin()
	{
		$option = $this->app->input->get('option', '', 'default');
		$view = $this->app->input->get('view', '', 'cmd');

		if ($option == 'com_easysocial' && $view == 'login')
		{
			return true;
		}

		return false;
	}

	/**
	 * Determines if the current access is for ES registration
	 *
	 * @return  boolean true or false
	 *
	 * @since  1.0.0
	 */
	public function isESUserRegistration()
	{
		$option = $this->app->input->get('option', '', 'default');
		$view = $this->app->input->get('view', '', 'cmd');

		if ($option == 'com_easysocial' && $view == 'registration')
		{
			return true;
		}

		return false;
	}

	/**
	 * Determines if the current access is for ES remind username
	 *
	 * @return  boolean true or false
	 *
	 * @since  1.0.0
	 */
	public function isESUserRemind()
	{
		$option = $this->app->input->get('option', '', 'default');
		$view = $this->app->input->get('view', '', 'cmd');
		$layout = $this->app->input->get('layout', '', 'cmd');

		if ($option == 'com_easysocial' && $view == 'account' && $layout == 'forgetusername')
		{
			return true;
		}

		return false;
	}

	/**
	 * Determines if the current access is for ES reset password
	 *
	 * @return  boolean true or false
	 *
	 * @since  1.0.0
	 */
	public function isESUserReset()
	{
		$option = $this->app->input->get('option', '', 'default');
		$view = $this->app->input->get('view', '', 'cmd');
		$layout = $this->app->input->get('layout', '', 'cmd');

		if ($option == 'com_easysocial' && $view == 'account' && $layout == 'forgetpassword')
		{
			return true;
		}

		return false;
	}

	/**
	 * Determines if the current access is for ES profile
	 *
	 * @return  boolean true or false
	 *
	 * @since  1.0.0
	 */
	public function isESUserProfile()
	{
		$option = $this->app->input->get('option', '', 'default');
		$view = $this->app->input->get('view', '', 'cmd');

		if ($option == 'com_easysocial' && $view == 'profile')
		{
			return true;
		}

		return false;
	}
}
