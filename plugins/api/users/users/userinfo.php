<?php
/**
 * @package     Com.Api
 * @subpackage  users
 * @copyright   Copyright (C) 2009-2017 Techjoomla, Techjoomla Pvt. Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access.
defined('_JEXEC') or die();

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Access\Access;
use Joomla\CMS\User\UserHelper;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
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
		$app = Factory::getApplication();
		// $userIdentifier = $app->input->get('id', 0, 'STRING');
		$userIdentifier = $app->input->post->get('id', 0, 'STRING');

		// echo "<pre>";print_r($userIdentifier);die("voweltesting2");
		$formData = $app->input->getArray();
		
		// Normalize groups parameter to always be an array
		// Support comma-separated values like groups[]=10,11
		// When PHP receives groups[]=10,11, it may parse it as groups[10]=11 (comma as array key separator)
		// So we need to handle both the keys and values, and also check for comma-separated strings
		if (isset($formData['groups']))
		{
			$finalGroups = array();
			
			if (is_array($formData['groups']))
			{
				// Already an array - could be from multiple groups[] parameters or from groups[]=10,11 parsed as groups[10]=11
				foreach ($formData['groups'] as $key => $group)
				{
					// Process the value
					$groupStr = trim((string)$group);
					
					if (strpos($groupStr, ',') !== false)
					{
						// Split comma-separated string like "10,11"
						$splitGroups = explode(',', $groupStr);
						foreach ($splitGroups as $splitGroup)
						{
							$trimmed = trim($splitGroup);
							if ($trimmed !== '' && is_numeric($trimmed))
							{
								$finalGroups[] = (int)$trimmed;
							}
						}
					}
					else
					{
						if ($groupStr !== '' && is_numeric($groupStr))
						{
							$finalGroups[] = (int)$groupStr;
						}
					}
					
					// If PHP parsed groups[]=10,11 as groups[10]=11, the key (10) is also a group ID
					// Add the key if it's numeric and positive
					if (is_numeric($key) && $key > 0)
					{
						$finalGroups[] = (int)$key;
					}
				}
			}

			
			// Remove duplicates and invalid values, re-index array
			$finalGroups = array_filter($finalGroups, function($value) {
				return $value > 0;
			});
			$formData['groups'] = array_values(array_unique($finalGroups));
		}
		
		// Normalize remove_groups parameter to always be an array
		// Support comma-separated values like remove_groups[]=10,11
		if (isset($formData['remove_groups']))
		{
			$finalRemoveGroups = array();
			
			if (is_array($formData['remove_groups']))
			{
				// Already an array - could be from multiple remove_groups[] parameters or from remove_groups[]=10,11 parsed as remove_groups[10]=11
				foreach ($formData['remove_groups'] as $key => $group)
				{
					// Process the value
					$groupStr = trim((string)$group);
					
					if (strpos($groupStr, ',') !== false)
					{
						// Split comma-separated string like "10,11"
						$splitGroups = explode(',', $groupStr);
						foreach ($splitGroups as $splitGroup)
						{
							$trimmed = trim($splitGroup);
							if ($trimmed !== '' && is_numeric($trimmed))
							{
								$finalRemoveGroups[] = (int)$trimmed;
							}
						}
					}
					else
					{
						if ($groupStr !== '' && is_numeric($groupStr))
						{
							$finalRemoveGroups[] = (int)$groupStr;
						}
					}
					
					// If PHP parsed remove_groups[]=10,11 as remove_groups[10]=11, the key (10) is also a group ID
					// Add the key if it's numeric and positive
					if (is_numeric($key) && $key > 0)
					{
						$finalRemoveGroups[] = (int)$key;
					}
				}
			}
			
			// Remove duplicates and invalid values, re-index array
			$finalRemoveGroups = array_filter($finalRemoveGroups, function($value) {
				return $value > 0;
			});
			$formData['remove_groups'] = array_values(array_unique($finalRemoveGroups));
		}
		
		$params = ComponentHelper::getParams("com_users");
		$response = new stdClass;

		$userData = array();
		$userData['id'] = $userIdentifier;
		$userData['name'] = $formData['name'];
		$userData['username'] = $formData['username'];

		$xidentifier = $app->input->server->get('HTTP_X_IDENTIFIER');
		$fidentifier = $app->input->server->get('HTTP_FORCECREATE');


		// Get User details
		// if (!empty($userIdentifier))
		// {
		// 	$user = Factory::getUser($userIdentifier);

		// 	if (empty($user->id))
		// 	{
		// 		ApiError::raiseError(400, Text::_('PLG_API_USERS_USER_DOES_NOT_EXIST_MESSAGE'));

		// 		return;
		// 	}

		// }

		if (empty($userIdentifier))
		{
			if ($formData['username'] == '' || $formData['name'] == '' || $formData['email1'] == '')
			{
				ApiError::raiseError(400, Text::_('PLG_API_USERS_REQUIRED_DATA_EMPTY_MESSAGE'));

				return;
			}

		}

		// Check user already register or not
		// $userInfo = $this->getUserDetails($formData['email1']);

		// if (!empty($userInfo))
		// {
		// 	if ($userInfo[0]->username === $formData['username'] && $userInfo[0]->username != $formData['username'])
		// 	{
		// 		ApiError::raiseError(400, Text::_('PLG_API_USERS_USERNAME_ALREADY_EXIST'));

		// 		return;
		// 	}
		// 	if ($userInfo[0]->email === $formData['email1'] && $userInfo[0]->id != $userIdentifier)
		// 	{
		// 		ApiError::raiseError(400, Text::_('PLG_API_USERS_EMAIL_ALREADY_EXIST'));

		// 		return;
		// 	}
		// }

		// Get current logged in user.
		$my = Factory::getUser();

		// Check if $userIdentifier is not set
		if (empty($userIdentifier))
		{
			if ($formData['password1'] == '')
			{
				ApiError::raiseError(400, Text::_('PLG_API_USERS_FIELD_PASSWORD1_MESSAGE'));

				return;
			}

			if($formData['password2'] == '')
			{
				ApiError::raiseError(400, Text::_('PLG_API_USERS_FIELD_PASSWORD2_MESSAGE'));

				return;
			}

			if($formData['password1'] != $formData['password2'])
			{
				ApiError::raiseError(400, Text::_('PLG_API_USERS_PASSWORD_NOT_MATCH_MESSAGE'));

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
				// If present then update or else dont include.
				if (!empty($formData['password1']))
				{
					if($formData['password1'] != $formData['password2'])
					{
						ApiError::raiseError(400, Text::_('PLG_API_USERS_PASSWORD_NOT_MATCH_MESSAGE'));

						return;
					}
					else
					{
						$formData['password'] = $formData['password1'];
					}
				}

				if (!empty($formData['block']) || $formData['block'] == 0)
				{
					$formData['block'] = $formData['block'];
				}

					// $userData['password1'] = $formData['password1'];
					// $userData['password2'] = $formData['password2'];
					// $userData['username'] = $formData['username'];
					// $userData['email1'] = $formData['email1'];
					// $userData['email2'] = $formData['email2'];
					// $userData['phone'] = $formData['phone'];
					// $userData['block'] = $formData['block'];

				// Handle groups: remove groups first, then add new groups
				$userGroups = $user->groups;
				
				// Remove groups if remove_groups parameter is provided
				if (!empty($formData['remove_groups']))
				{
					$userGroups = array_diff($userGroups, $formData['remove_groups']);
					// Re-index array after removal
					$userGroups = array_values($userGroups);
				}
				
				// Add newly added groups and keep the old one as it is.
				if (!empty($formData['groups']))
				{
					$formData['groups'] = array_unique(array_merge($userGroups, $formData['groups']));
				}
				else
				{
					// If no groups to add, but groups were removed, update with remaining groups
					if (!empty($formData['remove_groups']))
					{
						$formData['groups'] = $userGroups;
					}
				}

				$response = $this->storeUser($user, $formData);
				$this->plugin->setResponse($response);

				return;
			}
			else
			{
				if ($fidentifier)
				{
					$user = new JUser;

					if ($formData['password1'] == '')
					{
						ApiError::raiseError(400, Text::_('PLG_API_USERS_FIELD_PASSWORD1_MESSAGE'));

						return;
					}

					if($formData['password2'] == '')
					{
						ApiError::raiseError(400, Text::_('PLG_API_USERS_FIELD_PASSWORD2_MESSAGE'));

						return;
					}

					if($formData['password1'] != $formData['password2'])
					{
						ApiError::raiseError(400, Text::_('PLG_API_USERS_PASSWORD_NOT_MATCH_MESSAGE'));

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
					ApiError::raiseError(400, Text::_('PLG_API_USERS_USER_ABSENT_MESSAGE'));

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
		$input = Factory::getApplication()->input;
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
			// print_r($user);die;

			if (!$user->id)
			{
				ApiError::raiseError(400, Text::_('PLG_API_USERS_USER_NOT_FOUND_MESSAGE'));

				return;
			}
		}
		else
		{
			$user = Factory::getUser();

			if ($user->guest)
			{
				ApiError::raiseError(400, Text::_('JERROR_ALERTNOAUTHOR'));
			}
		}

		// Get Custom Fields Data
		JLoader::register('FieldsHelper', JPATH_ADMINISTRATOR . '/components/com_fields/helpers/fields.php');
		$customFields = FieldsHelper::getFields('com_users.user', $user, true);

		$fieldsArray = array();

		foreach ($customFields as $field) {

			$fieldsArray[$field->name]['value'] = $field->value;
			$fieldsArray[$field->name]['rawvalue'] = $field->rawvalue;
		}

		$user->com_fields = $fieldsArray;

		// Get Profile Fields Data
		$profile = UserHelper::getProfile($user->id);
		if(!empty($profile->profile['phone']))
		{
			$user->phone = $profile->profile['phone'];
		}

		$this->plugin->setResponse($user);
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
		$db = Factory::getDbo();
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
		$db = Factory::getDbo();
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
		$app = Factory::getApplication();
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
			$bindFormData['groups'] = $userData['groups'];

			if (!$user->bind($bindFormData))
			{
				ApiError::raiseError(400, $user->getError());

				return;
			}

			if (!$user->save())
			{
				ApiError::raiseError(400, $user->getError());

				return;
			}

			// Call the register model & save the data as we need to do the same actions which we have on a
			// website for registration
			// JLoader::import('components.com_users.models.registration', JPATH_SITE);
			// $model = BaseDatabaseModel::getInstance('registration', 'UsersModel', array('ignore_request' => true));

			// $userData['email1'] = $userEmailToBindData;

			// // Attempt to save the data.
			// $return = $model->register($userData);
		}
		else
		{
			$bindFormData['name'] = $userData['name'];
			$bindFormData['email'] = $userData['email1'];
			$bindFormData['username'] = $userData['username'];
			$bindFormData['password'] = $userData['password1'];
			$bindFormData['password2'] = $userData['password2'];
			$bindFormData['groups'] = $userData['groups'];

			if (!empty($formData['block']) || $formData['block'] == 0)
			{
				$bindFormData['block'] = $userData['block'];
			}

			if (!$user->bind($bindFormData))
			{
				ApiError::raiseError(400, $user->getError());

				return;
			}

			if (!$user->save())
			{
				ApiError::raiseError(400, $user->getError());

				return;
			}

			// Call the profile model & save the data as we need to do the same actions which we have on a
			// website for complete profile
			// JLoader::import('components.com_users.models.profile', JPATH_SITE);
			// $model = BaseDatabaseModel::getInstance('profile', 'UsersModel', array('ignore_request' => true));

			// // Attempt to save the data.
			// unset($userData['username']);
			// $return = $model->save($userData);

			// if ($return)
			// {
			// 	// Code to save the com fields
			// 	$db = Factory::getDbo();
			// 	$query = $db->getQuery(true);
			// 	$user  = Factory::getUser($userData['id']);

			// 	// Select the required fields from the table.
			// 	$query->select(
			// 			'DISTINCT a.id, a.title, a.name, a.checked_out' .
			// 			', a.state, a.access, a.created_user_id, a.ordering' .
			// 			', a.fieldparams, a.params, a.type, a.default_value, a.context, a.group_id' .
			// 			', a.label, a.description, a.required'
			// 	);

			// 	$query->from('#__fields AS a');

			// 	// Join over the users for the checked out user.
			// 	$query->select('uc.name AS editor')->join('LEFT', '#__users AS uc ON uc.id=a.checked_out');

			// 	// Join over the asset groups.
			// 	$query->select('ag.title AS access_level')->join('LEFT', '#__viewlevels AS ag ON ag.id = a.access');

			// 	// Join over the users for the author.
			// 	$query->select('ua.name AS author_name')->join('LEFT', '#__users AS ua ON ua.id = a.created_user_id');

			// 	// Join over the field groups.
			// 	$query->select('g.title AS group_title, g.access as group_access, g.state AS group_state, g.note as group_note');
			// 	$query->join('LEFT', '#__fields_groups AS g ON g.id = a.group_id');

			// 	// Filter by context
			// 	$query->where('a.context = ' . $db->quote('com_users.user'));

			// 	// Filter by access
			// 	$groups = implode(',', $user->getAuthorisedViewLevels());
			// 	$query->where('a.access IN (' . $groups . ') AND (a.group_id = 0 OR g.access IN (' . $groups . '))');

			// 	// Filter by State
			// 	$query->where('a.state = 1');
			// 	$query->where('(a.group_id = 0 OR g.state = 1)');
			// 	$query->order('a.ordering ASC');
			// 	$db->setQuery((string)$query);
			// 	$fields = $db->loadObjectList();

			// 	if (!$fields)
			// 	{
			// 		return true;
			// 	}

			// 	// Loading the fields model
			// 	JModelLegacy::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_fields/models', 'FieldsModel');
			// 	$model = BaseDatabaseModel::getInstance('Field', 'FieldsModel', array('ignore_request' => true));

			// 	// Get the profile image field id
			// 	$query = $db->getQuery(true);
			// 	$query->select('id');
			// 	$query->from('#__fields');
			// 	$query->where('name = "profile-image"');
			// 	$db->setQuery((string)$query);
			// 	$fieldId = $db->loadResult();

			// 	// Deleting the existing record as it is a reset
			// 	$query = $db->getQuery(true);
			// 	$query->delete($query->qn('#__fields_values'))
			// 		->where($query->qn('item_id') . ' = ' . $query->q($userData['id']))
			// 		->where($query->qn('field_id') . ' != ' . $query->q($fieldId));
			// 	$db->setQuery($query)->execute();

			// 	// Loop over the fields to save field values
			// 	foreach ($fields as $field)
			// 	{
			// 		// Determine the value if it is (un)available from the data
			// 		if (key_exists($field->name, $userData['com_fields']))
			// 		{
			// 			$value = $userData['com_fields'][$field->name] === false ? null : $userData['com_fields'][$field->name];
			// 		}
			// 		// Field not available on form, use stored value
			// 		else
			// 		{
			// 			$value = $field->rawvalue;
			// 		}

			// 		// If no value set (empty) remove value from database
			// 		if (is_array($value) ? !count($value) : !strlen($value))
			// 		{
			// 			$value = null;
			// 		}

			// 		// JSON encode value for complex fields
			// 		if (is_array($value) && (count($value, COUNT_NORMAL) !== count($value, COUNT_RECURSIVE) || !count(array_filter(array_keys($value), 'is_numeric'))))
			// 		{
			// 			$value = json_encode($value);
			// 		}

			// 		// Save the field value for the field and the item
			// 		$oldValue = $model->getFieldValue($field->id, $userData['id']);
			// 		$value    = (array) $value;

			// 		if ($oldValue === null)
			// 		{
			// 			// No records available, doing normal insert
			// 			$needsInsert = true;
			// 		}
			// 		elseif (count($value) == 1 && count((array) $oldValue) == 1)
			// 		{
			// 			// Only a single row value update can be done when not empty
			// 			$needsUpdate = is_array($value[0]) ? count($value[0]) : strlen($value[0]);
			// 			$needsDelete = !$needsUpdate;
			// 		}
			// 		else
			// 		{
			// 			// Multiple values, we need to purge the data and do a new
			// 			// insert
			// 			$needsDelete = true;
			// 			$needsInsert = true;
			// 		}

			// 		if ($needsInsert)
			// 		{
			// 			$newObj = new stdClass;

			// 			$newObj->field_id = (int) $field->id;
			// 			$newObj->item_id  = $userData['id'];

			// 			foreach ($value as $v)
			// 			{
			// 				$newObj->value = $v;

			// 				$db->insertObject('#__fields_values', $newObj);
			// 			}
			// 		}

			// 		if ($needsUpdate)
			// 		{
			// 			$updateObj = new stdClass;

			// 			$updateObj->field_id = (int) $field->id;
			// 			$updateObj->item_id  = $userData['id'];
			// 			$updateObj->value    = reset($value);

			// 			$db->updateObject('#__fields_values', $updateObj, array('field_id', 'item_id'));
			// 		}
			// 	}
			// }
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
					$response->message = Text::_('PLG_API_USERS_REGISTRATION_COMPLETE_VERIFY');
				}
				elseif ($return === 'useractivate')
				{
					$response->message = Text::_('PLG_API_REGISTRATION_COMPLETE_ACTIVATE');
				}
				else
				{
					$response->message = Text::_('PLG_API_USERS_ACCOUNT_CREATED_SUCCESSFULLY_MESSAGE');
				}
			}
			else
			{
				$response->message = Text::_('PLG_API_USERS_ACCOUNT_UPDATED_SUCCESSFULLY_MESSAGE');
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
		$app = Factory::getApplication();
		$userIdentifier = $app->input->get('id', 0, 'STRING');
		$xidentifier = $app->input->server->get('HTTP_X_IDENTIFIER', '', 'String');

		$loggedUser = Factory::getUser();

		// Check if I am a Super Admin
		$iAmSuperAdmin = $loggedUser->authorise('core.admin');

		$userToDelete = $this->retriveUser($xidentifier, $userIdentifier);

		if (!$userToDelete->id)
		{
			ApiError::raiseError(400, Text::_('PLG_API_USERS_USER_NOT_FOUND_MESSAGE'));

			return;
		}

		if ($loggedUser->id == $userToDelete->id)
		{
			ApiError::raiseError(400, Text::_('COM_USERS_USERS_ERROR_CANNOT_DELETE_SELF'));

			return;
		}

		// Access checks.
		$allow = $loggedUser->authorise('core.delete', 'com_users');

		// Don't allow non-super-admin to delete a super admin
		$allow = (!$iAmSuperAdmin && Access::check($userToDelete->id, 'core.admin')) ? false : $allow;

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
			ApiError::raiseError(403, Text::_('JERROR_CORE_DELETE_NOT_PERMITTED'));

			return;
		}

		$response = new stdClass;
		$response->message = Text::_('PLG_API_USERS_USER_DELETE_MESSAGE');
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
				$userId = UserHelper::getUserId($userIdentifier);

				if (!empty($userId))
				{
					$user = Factory::getUser($userId);
				}
				break;

			case 'email':
				$userId = $this->getUserId($userIdentifier);

				if (!empty($userId))
				{
					$user = Factory::getUser($userId);
				}
			break;

			default:
				$user = Factory::getUser($userIdentifier);
				break;
		}

		return $user;
	}
			
}
