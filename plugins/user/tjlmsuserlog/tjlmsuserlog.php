<?php
/**
 * @version    SVN: <svn_id>
 * @package    Plg_System_Tjlms
 * @copyright  Copyright (C) 2005 - 2014. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 * Shika is free software. This version may have been modified pursuant
 * to the GNU General Public License, and as distributed it includes or
 * is derivative of works licensed under the GNU General Public License or
 * other free or open source software licenses.
 */

// No direct access.
defined('_JEXEC') or die( 'Restricted access');
use Joomla\CMS\Factory;
use Joomla\Utilities\ArrayHelper;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Filesystem\File;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

jimport('joomla.filesystem.file');
jimport('joomla.html.parameter');
jimport('joomla.plugin.plugin');

// Load language file for plugin.
$lang = Factory::getLanguage();
$lang->load('tjlmsuserlog', JPATH_ADMINISTRATOR);

/**
 * Methods supporting a list of Tjlms action.
 *
 * @since  1.0.0
 */
class PlgUsertjlmsuserlog extends CMSPlugin
{
	/**
	 * Function used as a trigger after User login
	 *
	 * @param   MIXED  $user     user ID
	 * @param   MIXED  $options  Options available
	 *
	 * @return  boolean true or false
	 *
	 * @since  1.0.0
	 */
	public function onUserLogin($user, $options)
	{
		$db	= Factory::getDBO();
		$query = "select id from #__users where email = " . $db->quote($user['email']);
		$db->setQuery($query);
		$user_id = $db->loadResult();

		$action = "LOGIN";
		$this->addActivity($user_id, $action);

		return true;
	}

	//rahul added this function
	// public function onUserLogin($user, $options)
	// {
	// 	$db = Factory::getDBO();

	// 	$query = "SELECT id FROM #__users WHERE email = " . $db->quote($user['email']);
	// 	$db->setQuery($query);
	// 	$user_id = $db->loadResult();

	// 	// Joomla passes options as numeric array
	// 	$action = isset($options[1]['action']) ? $options[1]['action'] : "LOGIN";
	// 	$this->addActivity($user_id, $action);

	// 	return true;
	// }

	//end of function.


	/**
	 * Function used as a trigger after User Logout
	 *
	 * @param   MIXED  $user     user ID
	 * @param   MIXED  $options  Options available
	 *
	 * @return  boolean true or false
	 *
	 * @since  1.0.0
	 */
	public function onUserLogout($user, $options)
	{
		$db	= Factory::getDBO();
		$data = new stdClass;
		$user_id = $user['id'];
		$action = "LOGOUT";
		$this->addActivity($user_id, $action);

		return true;
	}

	/**
	 * Function used  add the Login and logout activity in TjLms
	 *
	 * @param   MIXED  $user_id  user ID
	 * @param   MIXED  $action   Action to be logged
	 *
	 * @return  boolean true or false
	 *
	 * @since  1.0.0
	 */
	public function addActivity($user_id, $action)
	{
		$path = JPATH_SITE . '/components/com_tjlms/helpers/main.php';

		if (File::exists($path))
		{
			if (!class_exists('comtjlmsHelper'))
			{
				JLoader::register('comtjlmsHelper', $path);
				JLoader::load('comtjlmsHelper');
			}

			$comtjlmsHelperObj	= new comtjlmsHelper;
			$comtjlmsHelperObj->addActivity($user_id, $action);
		}

		return true;
	}

	/**
	 * Remove all course related data for user
	 *
	 * Method is called after user data is deleted from the database
	 *
	 * @param   array    $user     Holds the user data
	 * @param   boolean  $success  True if user was successfully stored in the database
	 * @param   string   $msg      Message
	 *
	 * @return  boolean
	 *
	 * @since   1.6
	 */
	public function onUserAfterDelete($user, $success, $msg)
	{
		if (!$success)
		{
			return false;
		}

		$userId	= ArrayHelper::getValue($user, 'id', 0, 'int');

		if ($userId)
		{
			// ADDED BY RENU
			require_once JPATH_SITE . '/components/com_tjlms/helpers/courses.php';

			// ADDED BY RENU
			$this->coursesHelper = new TjlmsCoursesHelper;
			$deleteUserCourseInfo = $this->coursesHelper->deleteUserCourseRelatedData($userId);
		}

		return true;
	}

	/**
	 * Utility method to act on a user after it has been saved.
	 *
	 * This method assign default group, default page and default app.
	 *
	 * @param   array    $user     Holds the new user data.
	 * @param   boolean  $isnew    True if a new user is stored.
	 * @param   boolean  $success  True if user was successfully stored in the database.
	 * @param   string   $msg      Message.
	 *
	 * @return  boolean true or false
	 *
	 * @since   1.3.39
	 */
	public function onUserAfterSave($user, $isnew, $success, $msg)
	{
		if ($user['id'] && $isnew)
		{
			$params = JComponentHelper::getParams('com_tjlms');
			$app    = Factory::getApplication();

			if ($params['social_integration'] == 'easysocial' && $app->isClient('site') && (ComponentHelper::getComponent('com_easysocial', true)->enabled))
			{
				$esuser = ES::user($user['id']);
				$registration = ES::model('Registration');
				$registration->logRegistrationActivity($esuser);

				return true;
			}
		}

		$userId = (int) $user['id'];
		$userObj = JFactory::getUser($userId);
		$userGroups = $userObj->get('groups');

		$db = JFactory::getDbo();
		$query = $db->getQuery(true)
			->select('c.id, c.title')
			->from('#__tjlms_courses AS c')
			->join('LEFT', '#__fields_values AS fv ON fv.item_id = c.id')
			->join('LEFT', '#__fields AS f ON f.id = fv.field_id')
			->where("f.name = " . $db->quote('user-group-for-mandatory-course'))
			->group('c.id');
		$db->setQuery($query);
		$courses = $db->loadObjectList();

		foreach ($courses as $course) 
		{
			$query = $db->getQuery(true)
				->select('fv.value')
				->from('#__fields_values AS fv')
				->join('LEFT', '#__fields AS f ON f.id = fv.field_id')
				->where('fv.item_id = ' . (int) $course->id)
				->where('f.name = ' . $db->quote('user-group-for-mandatory-course'));
			$db->setQuery($query);
			$values = $db->loadColumn(); 
// 			print_r($userGroups);
// print_r($values);die('test');
			if (empty($values)) {
				continue;
			}

			$mandatoryGroups = array_unique(array_map('trim', $values));
	
			if (array_intersect($userGroups, $mandatoryGroups)) 
			{	
				$enrollArray = array();
				$enrollArray['user_id']     = $userId;
				$enrollArray['course_id']   = $course->id;
				$enrollArray['notify_user'] = 1;
				$enrollArray['state']       = 1;

				BaseDatabaseModel::addIncludePath(JPATH_SITE . '/components/com_tjlms/models');
				$enrolmentModel = BaseDatabaseModel::getInstance('Enrolment', 'TjlmsModel');
				$successfulEnroled = $enrolmentModel->userEnrollment($enrollArray);
			}
		}
	}
}
