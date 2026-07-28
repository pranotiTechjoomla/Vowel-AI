<?php
/**
 * @package     TJNotifications
 * @subpackage  Tjpush.google_fcm
 *
 * @copyright   Copyright (C) 2009 - 2019 Techjoomla. All rights reserved.
 * @license     http:/www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */

// No direct access
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Plugin\CMSPlugin;

require __DIR__ . '/vendor/autoload.php';
use Google\Auth\ApplicationDefaultCredentials;
use Google\Auth\Credentials\ServiceAccountCredentials;

/**
 * Class for Google fcm Tjpush Plugin
 *
 * @since  1.0.0
 */
class PlgTjpushGoogle_Fcm extends CMSPlugin
{
	/**
	 * Load the language file on instantiation.
	 *
	 * @var    boolean
	 *
	 * @since  3.2.11
	 */
	protected $autoloadLanguage = true;

	/**
	 * Constructor
	 *
	 * @param   string  $subject  subject
	 * @param   array   $config   config
	 *
	 * @since   1.0
	 */
	public function __construct($subject, $config)
	{
		parent::__construct($subject, $config);

		$this->fcmProjectId = $this->params->get('fcm_project_id');
		$this->timeout      = 30;
		$this->url          = 'https://fcm.googleapis.com/v1/projects/' . $this->fcmProjectId . '/messages:send';
	}

	/**
	 * Function to send the message
	 *
	 * @param   string  $address  Address
	 * @param   string  $message  Message
	 *
	 * @return  array  Returns array containing keys as phone, message and status
	 *
	 * @since  1.0
	 */
	public function onSendMessage($address, $message)
	{
		$return = array();

		try
		{
			// Specify the path to your application credentials
			// @putenv('GOOGLE_APPLICATION_CREDENTIALS=/path/to/service-account.json');
			$saJsonFile = JPATH_SITE . '/plugins/tjpush/google_fcm/service_account_key/service-account.json';

			// Define the scopes for your API call
			$scopes = 'https://www.googleapis.com/auth/firebase.messaging';

			// To get token using service account
			$sa = new ServiceAccountCredentials(
				$scopes,
				$saJsonFile
			);

			// Create jhttp object
			$headers = array(
				'content-type' => 'application/json; UTF-8',
				'authorization' => 'Bearer ' . $sa->fetchAuthToken()['access_token'],
			);

			$options = new JRegistry;
			$options->set('timeout', $this->timeout);
			$http    = new JHttp($options);

			// $message is a JSON template we get, add notification token to it
			$message                     = json_decode($message, true);
			$message['message']['token'] = $address;
			$message                     = json_encode($message);

			$response     = $http->post($this->url, $message, $headers);
			$responseBody = json_decode($response->body);

			if (isset($responseBody->error) && $responseBody->error->code !== 200)
			{
				throw new Exception($responseBody->error->message, $responseBody->error->code);
			}

			$return['success'] = 1;
		}
		// For PHP 7
		catch (Throwable $e)
		{
			$return['success'] = 0;
			$return['code']    = $e->getCode();
			$return['message'] = $e->getMessage();
			$return['trace']   = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);

			throw new Exception($e->getMessage(), $e->getCode());
		}
		// For PHP 5
		catch (Exception $e)
		{
			$return['success'] = 0;
			$return['code']    = $e->getCode();
			$return['message'] = $e->getMessage();
			$return['trace']   = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);

			throw new Exception($e->getMessage(), $e->getCode());
		}

		return $return;
	}

	/**
	 * Function to send the message
	 *
	 * @param   string  $address  Address
	 * @param   string  $message  Message
	 *
	 * @return  array  Returns array containing keys as phone, message and status
	 *
	 * @since  1.0
	 */
	public function onSendIOSMessage($address, $message)
	{
		$return = array();

		try
		{
			// Create HTTP headers for Expo push
			$headers = array(
				'Accept' => 'application/json',
				'Accept-Encoding' => 'gzip, deflate',
				'Content-Type' => 'application/json',
			);

			// Set HTTP options
			$options = new JRegistry;
			$options->set('timeout', $this->timeout ?: 30); // Fallback timeout
			$http = new JHttp($options);

			// Decode the message input, which must be JSON
			$message = json_decode($message, true);

			if (!$message || !is_array($message)) {
				throw new Exception("Invalid message format, must be valid JSON string");
			}

			if (empty($address)) {
				throw new Exception("Expo push token (address) is empty");
			}

			// Construct valid Expo payload
			$payload = array(
				'to'    => $address,
				'sound' => 'default',
				'title' => isset($message['title']) ? $message['title'] : 'Notification',
				'body'  => isset($message['body']) ? $message['body'] : '',
				'data'  => isset($message['data']) ? $message['data'] : new stdClass(),
			);

			$payloadJson = json_encode($payload);

			$response = $http->post('https://exp.host/--/api/v2/push/send', $payloadJson, $headers);
			$responseBody = json_decode($response->body);

			if (isset($responseBody->errors)) {
				throw new Exception("Expo push failed: " . json_encode($responseBody->errors));
			}

			$return['success'] = 1;
		}
		catch (Throwable $e)
		{
			$return['success'] = 0;
			$return['code']    = $e->getCode();
			$return['message'] = $e->getMessage();
			$return['trace']   = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);

			throw new Exception($e->getMessage(), $e->getCode());
		}
		catch (Exception $e)
		{
			$return['success'] = 0;
			$return['code']    = $e->getCode();
			$return['message'] = $e->getMessage();
			$return['trace']   = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS);

			throw new Exception($e->getMessage(), $e->getCode());
		}

		return $return;
	}


}
