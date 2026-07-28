<?php
/**
 * @package    Com_Tjfields
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2018 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later.
 */

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Controller\FormController;

/**
 * Item controller class.
 *
 * @since  1.4
 */
class TjloginControllerOtp extends FormController
{
	/**
	 * Method to request OTP
	 *
	 * @return string
	 *
	 * @since  1.0.0
	 */
	public function requestOtp()
	{
		// Check for request forgeries.
		// (JSession::checkToken() or JSession::checkToken('get')) or jexit(JText::_('JINVALID_TOKEN'));

		$input    = Factory::getApplication()->input->post;
		$userName = $input->get('username', '', 'username');

		if (empty($userName))
		{
			return false;
		}

		$otpModel = parent::getModel("Otp", "TjloginModel", array('ignore_request' => true));

		// Generate TOTP
		try
		{
			$totp = $otpModel->generateTotp($userName);
		}
		catch (Exception $e)
		{
			// @http_response_code($e->getCode());
			echo new JResponseJson($e);
			jexit();
		}

		// Send SMS OTP
		try
		{
			$success = $otpModel->sendOtp($userName, $totp);
		}
		catch (Exception $e)
		{
			// @http_response_code($e->getCode());
			echo new JResponseJson($e);
			jexit();
		}

		echo new JResponseJson($success);

		jexit();
	}
}
