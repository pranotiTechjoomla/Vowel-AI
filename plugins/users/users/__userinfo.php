<?php
/**
 * @package     Com.Api
 * @subpackage  users
 * @copyright   Copyright (C) 2009-2017 Techjoomla, Techjoomla Pvt. Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access.
defined('_JEXEC') or die();

/**
 * User Api.
 * Creates a new user, updates an existing user and gets data of an user
 *
 * @package  Com.Api
 *
 * @since    2.0
 */
class UsersApiResourceUserinfo extends ApiResource
{
	/**
	 * Function to create and edit user record.
	 *
	 * @return object|void User details on success. raise error on failure.
	 *
	 * @since   2.0
	 */
	public function post()
	{
		$app = JFactory::getApplication();
		$userIdentifier = $app->input->get('id', 0, 'String');
		$formData = $app->input->getArray();
		$params = JComponentHelper::getParams("com_users");
		$response = new stdClass;

		$userData = array();
		$userData['id'] = $userIdentifier;
		$userData['name'] = $formData['name'];
		$userData['username'] = $formData['username'];

		$xidentifier = $app->input->server->get('HTTP_X_IDENTIFIER');
		$fidentifier = $app->input->server->get('HTTP_FORCECREATE');

		// Get User details
		if (!empty($userIdentifier))
		{
			$user = JFactory::getUser($userIdentifier);

			if (empty($user->id))
			{
				ApiError::raiseError(400, JText::_('PLG_API_USERS_USER_DOES_NOT_EXIST_MESSAGE'));

				return;
			}

		}

		if (empty($userIdentifier))
		{
			if ($formData['username'] == '' || $formData['name'] == '' || $formData['email1'] == '' || $formData['email2'] == '' || $formData['phone'] == '')
			{
				ApiError::raiseError(400, JText::_('PLG_API_USERS_REQUIRED_DATA_EMPTY_MESSAGE'));

				return;
			}
		}
		//~ else
		//~ {
			//~ $formData['username'] = $user->username;
		//~ }

		if($formData['email1'] != $formData['email2'])
		{
			ApiError::raiseError(400, JText::_('PLG_API_USERS_EMAIL_NOT_MATCH_MESSAGE'));

			return;
		}

		// Check user already register or not
		$userInfo = $this->getUserDetails($formData['email1']);

		if (!empty($userInfo))
		{
			if ($userInfo[0]->username === $formData['username'] && $user->username != $formData['username'])
			{
				ApiError::raiseError(400, JText::_('PLG_API_USERS_USERNAME_ALREADY_EXIST'));

				return;
			}
			if ($userInfo[0]->email === $formData['email1'] && $user->email != $formData['email1'])
			{
				ApiError::raiseError(400, JText::_('PLG_API_USERS_EMAIL_ALREADY_EXIST'));

				return;
			}
		}

		// Get current logged in user.
		$my = JFactory::getUser();

		// Check if $userIdentifier is not set
		if (empty($userIdentifier))
		{
			if ($formData['password1'] == '')
			{
				ApiError::raiseError(400, JText::_('PLG_API_USERS_FIELD_PASSWORD1_MESSAGE'));

				return;
			}

			if($formData['password2'] == '')
			{
				ApiError::raiseError(400, JText::_('PLG_API_USERS_FIELD_PASSWORD2_MESSAGE'));

				return;
			}

			if($formData['password1'] != $formData['password2'])
			{
				ApiError::raiseError(400, JText::_('PLG_API_USERS_PASSWORD_NOT_MATCH_MESSAGE'));

				return;
			}

			// Set default group if nothing is passed for group.
			if (empty($formData['groups']))
			{
				$formData['groups'] = array($params->get("new_usertype", 2));
			}

			// Get a blank user object
			$user = new JUser;

			// Create new user.
			$response = $this->storeUser($user, $formData, 1);
			$this->plugin->setResponse($response);

			return;
		}
		else
		{
			// Get a user object
			$user = $this->retriveUser($xidentifier, $userIdentifier);
			$passedUserGroups = array();

			// If user is already present then update it according to access.
			if (!empty($user->id))
			{
				$iAmSuperAdmin	= $my->authorise('core.admin');

				// Check if regular user is tring to update himself.
				if ($my->id == $user->id || $iAmSuperAdmin)
				{
					// If present then update or else dont include.
					if (!empty($formData['password1']))
					{
						if($formData['password1'] != $formData['password2'])
						{
							ApiError::raiseError(400, JText::_('PLG_API_USERS_PASSWORD_NOT_MATCH_MESSAGE'));

							return;
						}
						else
						{
							$formData['password'] = $formData['password1'];
						}
					}

					if ($formData['employee-id'] == '' || $formData['designation-post'] == '' || $formData['department-name'] == '' || $formData['office-name'] == '')
					{
						ApiError::raiseError(400, JText::_('PLG_API_USERS_REQUIRED_DATA_EMPTY_MESSAGE'));

						return;
					}
					else
					{
						$userData['password1'] = $formData['password1'];
						$userData['password2'] = $formData['password2'];
						$userData['username'] = $user->username;
						$userData['email1'] = $formData['email1'];
						$userData['email2'] = $formData['email2'];
						$userData['phone'] = $formData['phone'];

						$userData['com_fields']['government-employee'] = $formData['government-employee'];
						$userData['com_fields']['employee-id'] = $formData['employee-id'];
						$userData['com_fields']['sso-id'] = $formData['sso-id'];
						$userData['com_fields']['designation-post'] = $formData['designation-post'];
						$userData['com_fields']['department-name'] = $formData['department-name'];
						$userData['com_fields']['office-name'] = $formData['office-name'];
						$userData['com_fields']['district'] = $formData['district'];
					}

					// Add newly added groups and keep the old one as it is.
					if (!empty($formData['groups']))
					{
						$userData['groups'] = array_unique(array_merge($user->groups, $formData['groups']));
					}

					$response = $this->storeUser($user, $userData);
					$this->plugin->setResponse($response);

					return;
				}
				else
				{
					ApiError::raiseError(400, JText::_('JERROR_ALERTNOAUTHOR'));

					return;
				}
			}
			else
			{
				if ($fidentifier)
				{
					$user = new JUser;

					if ($formData['password1'] == '')
					{
						ApiError::raiseError(400, JText::_('PLG_API_USERS_FIELD_PASSWORD1_MESSAGE'));

						return;
					}

					if($formData['password2'] == '')
					{
						ApiError::raiseError(400, JText::_('PLG_API_USERS_FIELD_PASSWORD2_MESSAGE'));

						return;
					}

					if($formData['password1'] != $formData['password2'])
					{
						ApiError::raiseError(400, JText::_('PLG_API_USERS_PASSWORD_NOT_MATCH_MESSAGE'));

						return;
					}

					// Set default group if nothing is passed for group.
					if (empty($formData['groups']))
					{
						$userData['groups'] = array($params->get("new_usertype", 2));
					}

					// Create new user.
					$response = $this->storeUser($user, $userData, 1);
					$this->plugin->setResponse($response);

					return;
				}
				else
				{
					ApiError::raiseError(400, JText::_('PLG_API_USERS_USER_ABSENT_MESSAGE'));

					return;
				}
			}
		}
	}

	/**
	 * Function get for user record.
	 *
	 * @return object|void User details on success otherwise raise error
	 *
	 * @since   2.0
	 */
	public function get()
	{
		$input = JFactory::getApplication()->input;
		$id = $input->get('id', 0, 'int');
		$xidentifier	= $input->server->get('HTTP_X_IDENTIFIER', '', 'String');

		/*
		 * If we have an id try to fetch the user
		 * @TODO write user field mapping logic here
		 */
		if ($id)
		{
			// Get a user object
			$user = $this->retriveUser($xidentifier, $id);

			if (! $user->id)
			{
				ApiError::raiseError(400, JText::_('PLG_API_USERS_USER_NOT_FOUND_MESSAGE'));

				return;
			}

			$this->plugin->setResponse($user);
		}
		else
		{
			$user = JFactory::getUser();

			if ($user->guest)
			{
				ApiError::raiseError(400, JText::_('JERROR_ALERTNOAUTHOR'));
			}

			$this->plugin->setResponse($user);
		}
	}

	/**
	 * Function to return userid if a user exists depending on email
	 *
	 * @param   string  $email  The email to search on.
	 *
	 * @return  integer  The user id or 0 if not found.
	 *
	 * @since   2.0
	 */
	private function getUserId($email)
	{
		$db = JFactory::getDbo();
		$query = $db->getQuery(true)
			->select($db->quoteName('id'))
			->from($db->quoteName('#__users'))
			->where($db->quoteName('email') . ' = ' . $db->quote($email));
		$db->setQuery($query, 0, 1);

		return $db->loadResult();
	}

	/**
	 * Function to return user details if a user exists depending on email
	 *
	 * @param   string  $email  The email to search on.
	 *
	 * @return  integer  The user id or 0 if not found.
	 *
	 * @since   2.0
	 */
	private function getUserDetails($email)
	{
		$db = JFactory::getDbo();
		$query = $db->getQuery(true)
			->select($db->quoteName(array('id', 'username', 'email', 'name')))
			->from($db->quoteName('#__users'))
			->where($db->quoteName('email') . ' = ' . $db->quote($email));
		$db->setQuery($query);

		return $db->loadObjectList();
	}

	/**
	 * Funtion for bind and save data and return response.
	 *
	 * @param   Object   $user      The user object.
	 * @param   Array    $userData  Array of user data to be added or updated.
	 * @param   Boolean  $isNew     Flag to differentiate the update of create action.
	 *
	 * @return  object|void  $response  the response object created on after user saving. void and raise error
	 *
	 * @since   2.0
	 */
	private function storeUser($user, $userData, $isNew = 0)
	{
		$app = JFactory::getApplication();
		$response = new stdClass;

		// Manipulate profile field data
		$profile = array();
		$userData['profile']['phone'] = $userData['phone'];
		$userEmailToBindData = $userData['email1'];
		unset($userData['phone']);

		if ($isNew)
		{
			$bindFormData['name'] = $userData['name'];
			$bindFormData['email'] = $userData['email1'];
			$bindFormData['username'] = $userData['username'];
			$bindFormData['password'] = $userData['password1'];

			if (!$user->bind($bindFormData))
			{
				ApiError::raiseError(400, $user->getError());

				return;
			}

			// Call the register model & save the data as we need to do the same actions which we have on a
			// website for registration
			JLoader::import('components.com_users.models.registration', JPATH_SITE);
			$model = JModelLegacy::getInstance('registration', 'UsersModel', array('ignore_request' => true));

			$userData['email1'] = $userEmailToBindData;

			// Attempt to save the data.
			$return = $model->register($userData);
		}
		else
		{
			// Call the profile model & save the data as we need to do the same actions which we have on a
			// website for complete profile
			JLoader::import('components.com_users.models.profile', JPATH_SITE);
			$model = JModelLegacy::getInstance('profile', 'UsersModel', array('ignore_request' => true));

			// Attempt to save the data.
			unset($userData['username']);
			$return = $model->save($userData);

		}

		// Check for errors.
		if ($return === false)
		{
			ApiError::raiseError(400, $model->getError());

			return;
		}
		else
		{
			// Get user id & details
			$userDetails = $this->getUserDetails($userData['email1']);
			$response->id = $userDetails[0]->id;
			$response->username = $userDetails[0]->username;
			$response->email = $userDetails[0]->email;
			$response->name = $userDetails[0]->name;

			if ($isNew)
			{
				if ($return === 'adminactivate')
				{
					$response->message = JText::_('PLG_API_USERS_REGISTRATION_COMPLETE_VERIFY');
				}
				elseif ($return === 'useractivate')
				{
					$response->message = JText::_('PLG_API_REGISTRATION_COMPLETE_ACTIVATE');
				}
				else
				{
					$response->message = JText::_('PLG_API_USERS_REGISTRATION_SAVE_SUCCESS');
				}
			}
			else
			{
				$response->message = JText::_('PLG_API_USERS_USERS_PROFILE_SAVE_SUCCESS');
			}
		}

		return $response;
	}

	/**
	 * Function delete is used to delete the respective user record.
	 *
	 * @return void
	 *
	 * @since   2.0
	 */
	public function delete()
	{
		$app = JFactory::getApplication();
		$userIdentifier = $app->input->get('id', 0, 'STRING');
		$xidentifier = $app->input->server->get('HTTP_X_IDENTIFIER', '', 'String');

		$loggedUser = JFactory::getUser();

		// Check if I am a Super Admin
		$iAmSuperAdmin = $loggedUser->authorise('core.admin');

		$userToDelete = $this->retriveUser($xidentifier, $userIdentifier);

		if (!$userToDelete->id)
		{
			ApiError::raiseError(400, JText::_('PLG_API_USERS_USER_NOT_FOUND_MESSAGE'));

			return;
		}

		if ($loggedUser->id == $userToDelete->id)
		{
			ApiError::raiseError(400, JText::_('COM_USERS_USERS_ERROR_CANNOT_DELETE_SELF'));

			return;
		}

		// Access checks.
		$allow = $loggedUser->authorise('core.delete', 'com_users');

		// Don't allow non-super-admin to delete a super admin
		$allow = (!$iAmSuperAdmin && JAccess::check($userToDelete->id, 'core.admin')) ? false : $allow;

		if ($allow)
		{
			if (!$userToDelete->delete())
			{
				ApiError::raiseError(400, $userToDelete->getError());

				return;
			}
		}
		else
		{
			ApiError::raiseError(403, JText::_('JERROR_CORE_DELETE_NOT_PERMITTED'));

			return;
		}

		$response = new stdClass;
		$response->message = JText::_('PLG_API_USERS_USER_DELETE_MESSAGE');
		$this->plugin->setResponse($response);

		return;
	}

	/**
	 * Function retriveUser for get user details depending upon the identifier.
	 *
	 * @param   string  $xidentifier     Flag to differentiate the column value.
	 *
	 * @param   string  $userIdentifier  userId
	 *
	 * @return  object  $user  Juser object if user exist otherwise std class.
	 *
	 * @since   2.0
	 */
	private function retriveUser($xidentifier, $userIdentifier)
	{
		$user = new stdClass;

		switch ($xidentifier)
		{
			case 'username':
				$userId = JUserHelper::getUserId($userIdentifier);

				if (!empty($userId))
				{
					$user = JFactory::getUser($userId);
				}
				break;

			case 'email':
				$userId = $this->getUserId($userIdentifier);

				if (!empty($userId))
				{
					$user = JFactory::getUser($userId);
				}
			break;

			default:
				$user = JFactory::getUser($userIdentifier);
				break;
		}

		return $user;
	}
}
