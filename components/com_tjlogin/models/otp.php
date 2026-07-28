<?php
/**
 * @version    SVN: <svn_id>
 * @package    TJField
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2014-2016 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later.
 */
defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Component\ComponentHelper;

use OTPHP\TOTP;
use ParagonIE\ConstantTime\Base32;

require_once JPATH_ROOT . '/components/com_tjlogin/libraries/otphp/vendor/autoload.php';

/**
 * OTP login
 *
 * @since  1.0.0
 */
class TjloginModelOtp extends BaseDatabaseModel
{
	/**
	 * Constructor.
	 *
	 * @param   array  $config  An optional associative array of configuration settings.
	 *
	 * @see     \JModelLegacy
	 * @since   1.6
	 */
	public function __construct($config = array())
	{
		parent::__construct($config);

		$this->params     = ComponentHelper::getParams('com_tjlogin');
		$this->totpPeriod = $this->params->get('totp_period', '60');
		$this->totpLength = $this->params->get('totp_length', '8');
		$this->smsPlugin  = $this->params->get('tjsms_plugin');
		$this->user	   = new stdClass;
	}

	/**
	 * Validate user
	 *
	 * @param   string  $userName  Username
	 *
	 * @return  boolean
	 *
	 * @since   1.0.0
	 */
	protected function validateUser($userName)
	{
		if (empty($userName))
		{
			throw new Exception(Text::_('COM_TJLOGIN_TOTP_ERR_EMPTY_USERNAME'), 400);

			return false;
		}

		// Get a database object
		$db    = Factory::getDbo();
		$query = $db->getQuery(true)
			->select('id, name')
			->from('#__users')
			->where('username = ' . $db->quote($userName));

		$db->setQuery($query);
		$result = $db->loadObject();

		if (!$result)
		{
			throw new Exception(Text::_('COM_TJLOGIN_TOTP_ERR_INVALID_USERNAME'), 400);

			return false;
		}

		// Set user's name for later use
		$this->user->name = $result->name;

		return true;
	}

	/**
	 * Validate mobile number
	 *
	 * @param   string  $userName  Username
	 *
	 * @return  boolean
	 *
	 * @since   1.0.0
	 */
	protected function validateMobileNumber($userName)
	{
		if (empty($userName))
		{
			throw new Exception(Text::_('COM_TJLOGIN_TOTP_ERR_EMPTY_USERNAME'), 400);

			return false;
		}

		// Eliminate every char except 0-9
		$justNums = preg_replace("/[^0-9]/", '', $userName);

		if (strlen($justNums) < 10)
		{
			throw new Exception(Text::_('COM_TJLOGIN_TOTP_ERR_INVALID_MOBILE'), 400);

			return false;
		}

		return true;
	}

	/**
	 * Generate secret string for base32 secret generation
	 *
	 * @param   string  $userName  Username
	 *
	 * @return  string
	 *
	 * @since   1.0.0
	 */
	protected function generateSecretString($userName)
	{
		// Get secret from joomla config
		$jSecret  = Factory::getConfig()->get('secret');
		$secret   = array();

		// Take even characters from username
		// + country code + mobile number => considering 14 digits
		for ($i = 0;  $i < 14; $i++)
		{
			if ($i % 2 == 0 && isset($userName[$i]))
			{
				$secret[] = $userName[$i];
			}
		}

		// Take odd characters from joomla secret
		for ($j = 0;  $j < 20; $j++)
		{
			if ($j % 2 !== 0 && isset($jSecret[$j]))
			{
				$secret[] = $jSecret[$j];
			}
		}

		// Add actual username to avoid surprise duplicate secrets
		// So with username + even + odd combination, it becomes unique
		$secretString = $userName . implode('', $secret);

		return $secretString;
	}

	/**
	 * Generate TOTP
	 *
	 * @param   string  $userName  Username
	 *
	 * @return  string|boolean
	 *
	 * @since   1.0.0
	 */
	public function generateTotp($userName)
	{
		if (!$this->validateUser($userName))
		{
			return false;
		}

		if (!$this->validateMobileNumber($userName))
		{
			return false;
		}

		$secretString = $this->generateSecretString($userName);

		/*echo '<br/>' . $secretString;
		echo '<br/>' . $this->totpPeriod;
		echo '<br/>' . $this->totpLength;*/

		// Generate base32 secret from secretString
		$mySecret = trim(Base32::encode($secretString));

		// Generate TOTP
		$otp = TOTP::create($mySecret, $this->totpPeriod, 'sha1', $this->totpLength);

		/*echo '<br/>' . $otp->now();*/

		return $otp->now();
	}

	/**
	 * Send OTP
	 *
	 * @param   string  $userName  Username
	 * @param   string  $otp       TOTP
	 * @param   string  $message   Send message with OTP
	 *
	 * @return  boolean
	 *
	 * @since   1.0.0
	 */
	public function sendOtp($userName, $otp, $message = '')
	{
		if (!$this->smsPlugin)
		{
			throw new Exception(Text::_('COM_TJLOGIN_TOTP_ERR_NO_SMS_PLUGIN_SET'), 500);
		}

		
		JPluginHelper::importPlugin('tjsms', $this->smsPlugin);

		if (empty($message))
		{
			// Generate SMS text
			$siteName = Factory::getConfig()->get('sitename');
			$message  = Text::sprintf('COM_TJLOGIN_TOTP_MSG_TEXT', $this->user->name, $otp, $siteName);
		}

		// Trigger for - Send SMS TOTP
		try
		{
			$return = Factory::getApplication()->triggerEvent('send_SMS', array($userName, $message));

			return $return[0]['success'];
		}
		catch (Exception $e)
		{
			throw new Exception($e->getMessage(), $e->getCode());

			return false;
		}
	}
}
