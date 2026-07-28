<?php
/**
 * @package     TJ.OTP.Login
 * @subpackage  Api.tjtotp
 *
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Component\ComponentHelper;

/**
 * API resource Class for TOTP
 *
 * @since  1.0.0
 */
class TjtotpApiResourceTotp extends ApiResource
{
	/**
	 * Get method
	 *
	 * @return  void
	 *
	 * @since   1.0
	 */
	public function get()
	{
		ApiError::raiseError(400, Text::_('GET method not supported'));
	}

	/**
	 * Subscribe method
	 *
	 * @return  json
	 *
	 * @since   1.0
	 */
	public function post()
	{
		$success = false;

		try
		{
			$tjparams     = ComponentHelper::getParams('com_tjlogin');
			$countryDialcode = $tjparams->get('default_country_dialcode');

			$input    = Factory::getApplication()->input->post;
			$userName = $input->get('username', '', 'username');
			$userName = $userName ? $countryDialcode . $userName : '';

			JLoader::import('otp', JPATH_SITE . '/components/com_tjlogin/models');
			$otpModel = new TjloginModelOtp;

			// Generate TOTP
			try
			{
				$totp = $otpModel->generateTotp($userName);
			}
			catch (Exception $e)
			{
				throw new Exception($e->getMessage(), $e->getCode());

				return false;
			}

			// Send SMS OTP
			try
			{
				$success = $otpModel->sendOtp($userName, $totp);
			}
			catch (Exception $e)
			{
				throw new Exception($e->getMessage(), $e->getCode());

				return false;
			}
		}
		catch (\Exception $e)
		{
			ApiError::raiseError($e->getCode(), Text::_($e->getMessage()));
		}

		$this->plugin->setResponse($success);
	}
}
