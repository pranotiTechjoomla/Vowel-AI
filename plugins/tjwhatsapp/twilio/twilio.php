<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  Tjwhatsapp.twilio
 *
 * @copyright   Copyright (C) 2009 - 2022 Techjoomla. All rights reserved.
 * @license     http:/www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */

// No direct access
defined('_JEXEC') or die('Restricted access');


require __DIR__ . '/vendor/autoload.php';

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Language\Text;
use Twilio\Rest\Client;

/**
 * Class for Twilio Tjwhatsapp Plugin
 *
 * @since  1.0.0
 */
class PlgTjwhatsappTwilio extends CMSPlugin
{
	/**
	 * Load the language file on instantiation.
	 *
	 * @var    boolean
	 *
	 * @since  1.0.0
	 */
	protected $autoloadLanguage = true;

	/**
	 * Constructor
	 *
	 * @param   string  $subject  subject
	 * @param   array   $config   config
	 *
	 * @since   1.0.0
	 */
	public function __construct($subject, $config)
	{
		parent::__construct($subject, $config);

		$this->accountSid = $this->params->get('account_sid');
		$this->apiKey     = $this->params->get('api_key');
		$this->from       = $this->params->get('from');
		$this->shortUrl   = $this->params->get('allowShortUrl');
		$this->msid       = $this->params->get('messagingServiceid');
	}

	/**
	 * Function to send the message
	 *
	 * @param   string  $phone       Phone (if multiple phone numbers then comma seperated numbers)
	 * @param   string  $message     Message
	 *
	 * @return  array  Returns array containing keys as phone, message and status
	 *
	 * @since   1.0.0
	 */
	protected function send($phone, $message, $replacements, $templateId)
	{
		// Check phone
		if (trim($phone) == "" || strlen($phone) == 0)
		{
			return array("error" => Text::_('PLG_TJWHATSAPP_ERROR_INVALID_NUMBER'));
		}

		// Check the message
		if (trim($message) == "" || strlen($message) == 0)
		{
			return array("error" => Text::_('PLG_TJWHATSAPP_ERROR_INVALID_MESSAGE'));
		}

		$return = array();

		// If using whatsapp content builder then options are different
		if ($templateId)
		{
			$options = [
				'from' => 'whatsapp:' . $this->from,
				'contentSid' => $templateId,
				"contentVariables" => json_encode($replacements)
			];
		}
		else
		{
			$options = [
				// A Twilio phone number you purchased at twilio.com/console
				'from' => 'whatsapp:' . $this->from,

				// The body of the text message you'd like to send
				'body' => $message
			];
		}
		// Check if "messagingServiceSid" and "shortenUrls" both exist before using

		if ($this->shortUrl == true && $this->msid)
		{
			$options["messagingServiceSid"] = $this->msid;
			$options["shortenUrls"]         = $this->shortUrl;
		}

		// Store the numbers from the string to an array
		$phoneList = explode(",", $phone);

		// Send whatsapp message to each number
		foreach ($phoneList as $phone)
		{
			try
			{
				// Your Account SID and Auth Token from twilio.com/console
				$sid    = $this->accountSid;
				$token  = $this->apiKey;
				$client = new Client($sid, $token);

				$responseBody = $client->messages->create('whatsapp:' . $phone, $options);

				$return['success'] = 1;

				if ($responseBody->status !== 'sent' && $responseBody->status !== 'queued')
				{
					$return['success'] = 0;
					throw new Exception($responseBody->error_message, $responseBody->error_code);
				}
			}
			catch (Exception $e)
			{
				$return['success'] = 0;
				$return['code']    = $e->getCode();
				$return['message'] = $e->getMessage();
				$return['trace']   = $e->getTrace();

				throw new Exception($e->getMessage(), $e->getCode());
			}
		}

		return $return;
	}

	/**
	 * Functions to send message
	 *
	 * @param   string  $phone       phone (if multiple phone numbers then comma seperated numbers)
	 * @param   string  $message     message
	 *
	 * @return  array
	 *
	 * @since  1.0.0
	 */
	public function onSendMessage($phone, $message, $replacements, $templateId = 0)
	{
		return $this->send($phone, $message, $replacements, $templateId);
	}
}
