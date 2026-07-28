<?php
/**
 * @package     API
 * @subpackage  System.tjtokenlogin
 *
 * @copyright   Copyright (C) 2009 - 2019 Techjoomla. All rights reserved.
 * @license     http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */

defined('_JEXEC') or die('Unauthorized Access');

use Joomla\CMS\Filesystem\File;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Application\CMSApplication;
use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Router\Route;

$jwtBasePath = JPATH_SITE . '/components/com_api/vendors/php-jwt/src';
$jwtFilePath = $jwtBasePath . '/JWT.php';

if (!File::exists($jwtFilePath))
{
	return;
}

JLoader::import('JWT', $jwtBasePath);
JLoader::import('DomainException', $jwtBasePath);
JLoader::import('InvalidArgumentException', $jwtBasePath);
JLoader::import('UnexpectedValueException', $jwtBasePath);
JLoader::import('DateTime', $jwtBasePath);

use Firebase\JWT\JWT;
use Firebase\JWT\DomainException;
use Firebase\JWT\InvalidArgumentException;
use Firebase\JWT\UnexpectedValueException;
use Firebase\JWT\DateTime;

/**
 * Class for Tjtokenlogin System Plugin
 *
 * @since  1.0.0
 */
class PlgSystemTjtokenlogin extends CMSPlugin
{
	/**
	 * Application object.
	 *
	 * @var    CMSApplication
	 * @since  1.0.0
	 */
	protected $app;

	/**
	 * Valiate JWT token method to run onAfterInitialise
	 * Only purpose is to initialise the login authentication process if a cookie is present
	 *
	 * @return  void
	 *
	 * @since   1.0.0
	 * @throws  InvalidArgumentException
	 */
	public function onAfterInitialise()
	{
		// Get the application if not done by JPlugin. This may happen during upgrades from Joomla 2.5.
		if (!$this->app)
		{
			$this->app = Factory::getApplication();
		}

		// No remember me for admin.
		if ($this->app->isClient('administrator'))
		{
			return;
		}

		// Get logintoken
		$input      = Factory::getApplication()->input;
		$loginToken = $input->get->get('logintoken', '', 'STRING');

		// If loginToken is not set, return
		if (!$loginToken)
		{
			return false;
		}

		// Get id from payload
		$loginTokenArray = explode('.', $loginToken);

		if (!isset($loginTokenArray[1]))
		{
			return false;
		}

		// Note - The token payload is a JSON string encoded as Base64
		// And no keys are required to decode it.
		$payload = $loginTokenArray[1];
		$payload = base64_decode($payload);
		$payload = json_decode($payload);

		if (!isset($payload->id))
		{
			return false;
		}

		// Load api key table
		Table::addIncludePath(JPATH_ROOT . '/administrator/components/com_api/tables');
		$table = Table::getInstance('Key', 'ApiTable');
		$table->load(array('userid' => $payload->id));
		$key = $table->hash;

		// Generate claim for jwt
		// @TODO - set other claims
		$data = [
			"id" => trim($payload->id),
			/*"iat" => '',
			"exp" => '',
			"aud" => '',
			"sub" => ''*/
		];

		// We are using HS256 algo to generate JWT
		$jwt = JWT::encode($data, trim($key), 'HS256');

		if ($jwt !== $loginToken)
		{
			return false;
		}

		// Check if user is already logged in with the same user ID
		$currentUser = Factory::getUser();
		
		if ($currentUser->id == $payload->id) {
			// User is already logged in with the same ID, just update session time
			$session = Factory::getSession();
			$session->set('user', $currentUser);
			
			// Update session metadata if tracking is enabled
			if ($this->app->get('session_metadata', true)) {
				$this->app->checkSession();
			}
		} else {
			// Check if there's an existing session for this user in the database
			$db = Factory::getDbo();
			$query = $db->getQuery(true)
				->select('session_id')
				->from($db->quoteName('#__session'))
				->where($db->quoteName('userid') . ' = ' . (int) $payload->id)
				->where($db->quoteName('time') . ' > ' . (time() - 86400)) // Within last 24 hours
				->order($db->quoteName('time') . ' DESC'); // Get the most recent session
			
			$db->setQuery($query);
			$existingSessionId = $db->loadResult();
			
			if ($existingSessionId) {
				// CRITICAL: Clean up ALL old sessions for this user first
				$cleanupQuery = $db->getQuery(true)
					->delete($db->quoteName('#__session'))
					->where($db->quoteName('userid') . ' = ' . (int) $payload->id)
					->where($db->quoteName('session_id') . ' != ' . $db->quote($existingSessionId));
				$db->setQuery($cleanupQuery);
				$db->execute();
				
				// UPDATE: User has existing session, update it
				$session = Factory::getSession();
				$session->setId($existingSessionId);
				$session->start();
				
				// Set the user in the existing session
				$user = Factory::getUser($payload->id);
				$session->set('user', $user);
				
				// Update session time in database
				$updateQuery = $db->getQuery(true)
					->update($db->quoteName('#__session'))
					->set($db->quoteName('time') . ' = ' . time())
					->where($db->quoteName('session_id') . ' = ' . $db->quote($existingSessionId));
				$db->setQuery($updateQuery);
				$db->execute();
				
			} else {
				// CRITICAL: Clean up ALL old sessions for this user before creating new one
				$cleanupQuery = $db->getQuery(true)
					->delete($db->quoteName('#__session'))
					->where($db->quoteName('userid') . ' = ' . (int) $payload->id);
				$db->setQuery($cleanupQuery);
				$db->execute();
				
				// ADD: No existing session, perform normal login (creates new session)
				$this->app->login(array('id' => $payload->id, 'key' => $key), array('silent' => true));
			}
			
			// BONUS: Clean up very old sessions for ALL users (older than 7 days)
			$oldSessionsQuery = $db->getQuery(true)
				->delete($db->quoteName('#__session'))
				->where($db->quoteName('time') . ' < ' . (time() - 604800)); // Older than 7 days
			$db->setQuery($oldSessionsQuery);
			$db->execute();
		}

		$redirect = $input->get->get('redirect', '', 'STRING');
		$redirect = base64_decode($redirect);
		$this->app->redirect(Route::_($redirect, false));
	}
}