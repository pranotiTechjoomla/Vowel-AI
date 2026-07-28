<?php
/**
 * @version    SVN: <svn_id>
 * @package    Com_Multiagency
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2017 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later.
 */

defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\Registry\Registry;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\User\UserHelper;

/**
 * Class MultiagencyFrontendHelper
 *
 * @since  1.6
 */
class MultiagencyFrontendHelpers
{
	/**
	 * Get an instance of the named model
	 *
	 * @param   string  $name  Model name
	 *
	 * @return null|object
	 */
	public static function getModel($name)
	{
		$model = null;

		// If the file exists, let's
		if (file_exists(JPATH_SITE . '/components/com_multiagency/models/' . strtolower($name) . '.php'))
		{
			require_once JPATH_SITE . '/components/com_multiagency/models/' . strtolower($name) . '.php';
			$model = JModelLegacy::getInstance($name, 'MultiagencyModel');
		}

		return $model;
	}

	/**
	 * Gets the files attached to an item
	 *
	 * @param   int     $pk     The item's id
	 *
	 * @param   string  $table  The table's name
	 *
	 * @param   string  $field  The field's name
	 *
	 * @return  array  The files
	 */
	public static function getFiles($pk, $table, $field)
	{
		$db = JFactory::getDbo();
		$query = $db->getQuery(true);

		$query
			->select($field)
			->from($table)
			->where('id = ' . (int) $pk);

		$db->setQuery($query);

		return explode(',', $db->loadResult());
	}

	/**
	 * Gets the edit permission for an user
	 *
	 * @param   mixed  $item  The item
	 *
	 * @return  bool
	 */
	public static function canUserEdit($item)
	{
		$permission = false;
		$user       = JFactory::getUser();

		if ($user->authorise('core.edit', 'com_multiagency'))
		{
			$permission = true;
		}
		else
		{
			if (isset($item->created_by))
			{
				if ($user->authorise('core.edit.own', 'com_multiagency') && $item->created_by == $user->id)
				{
					$permission = true;
				}
			}
			else
			{
				$permission = true;
			}
		}

		return $permission;
	}

	/**
	 * Method to create the new user.
	 *
	 * @param   array   $data            The form data
	 *
	 * @param   vachar  $randomPassword  randam password
	 *
	 * @return userid
	 *
	 * @throws Exception
	 * @since 1.6
	 */
	public function createnewuser($data, $randomPassword)
	{
		jimport('joomla.user.helper');
		jimport('joomla.application.component.helper');

		$app  = Factory::getApplication();
		$authorize = Factory::getACL();

		$user = clone Factory::getUser($data['id']);

		// Added to fetch data of organsiation form
		$input = Factory::getApplication()->input;
		$formData = new Registry($input->get('jform', '', 'array'));

		$user->set('id', $data['id']);
		$user->set('usertype', 'Registered');
		$params = ComponentHelper::getParams('com_multiagency');

		if (empty($user->id))
		{
			$agencyMangerRoleId = $params->get('agency_manager_role');
			$agencyUserRoleId = $params->get('agency_user_role');
			$userGroup = '';

			if ($data['agency_role'] == $agencyMangerRoleId)
			{
				$userGroup = $params->get('multiagency_manager_group');
			}
			
			if ($data['agency_role'] == $agencyUserRoleId)
			{
				$userGroup = $params->get('multiagency_user_group');
			}

			$user->set('groups', array('2', $userGroup));
		}

			$user->set('name', $data['name']);
			$user->set('email', $data['email']);
			$user->set('username', $data['email']);

			if (!$data['id'])
			{
				$user->set('lastvisitDate', '');
				$user->set('requireReset', 1);
			}

			// Check if password is entered
			// Todo: Need update the function if user added password manually then no need to requireReset
			if ($data['reset_password'] && !$randomPassword)
			{
				$user->set('password', UserHelper::hashPassword($data['password']));
				$user->set('requireReset', 1);
			}
			elseif ($randomPassword)
			{
				$user->set('password', UserHelper::hashPassword($data['password']));
				$user->set('requireReset', 0);
			}

		$user->set('password_clear', $randomPassword);
		$message = '';

		$date = Factory::getDate();

		if (!$data['id'])
		{
			$user->set('registerDate', $date->toSql());
		}

		// True on success, false otherwise

		$user->save();

		return $user;
	}

	/**
	 * Method to create joomla user using the easysocial API
	 *
	 * @param   array  $data  The form data
	 *
	 * @return userid
	 *
	 * @throws Exception
	 * @since 1.6
	 */
	public function createESuser($data)
	{
		if (!class_exists('ES'))
		{
			$path = JPATH_ADMINISTRATOR . "/components/com_easysocial/includes/easysocial.php";

			JLoader::register('ES', $path);
			JLoader::load('ES');
		}

		// Get field id based on unique name of field @TODO need to be get from easysocial but there no method
		$fieldid = $this->getESFieldId("JOOMLA_FULLNAME");

		// Build ES field name and object
		$data[SOCIAL_FIELDS_PREFIX . $fieldid] = new stdClass;
		$data[SOCIAL_FIELDS_PREFIX . $fieldid]->first = $data['first_name'];
		$data[SOCIAL_FIELDS_PREFIX . $fieldid]->middle = '';
		$data[SOCIAL_FIELDS_PREFIX . $fieldid]->last = $data['last_name'];
		$data[SOCIAL_FIELDS_PREFIX . $fieldid]->name = $data['name'];

		// Process required data for ES user registration
		ES::load("user");

		// Default user profile
		$profileId = 1;

		// Create empty ES user object
		$user = new SocialUser;

		// Create an options array for custom fields
		$options = array();

		// Set the profile id
		$options['profile_id'] = $profileId;

		// Set the group
		$options['group'] = SOCIAL_FIELDS_GROUP_USER;

		// Since this is at auto registration so we assume admin is editing someone else.
		$options['visible'] = SOCIAL_PROFILES_VIEW_REGISTRATION;

		// Get fields model
		$fieldsModel = ES::model('Fields');

		// Get the custom fields
		$fields = $fieldsModel->getCustomFields($options);

		// Now create profile type object for default config
		$profile = FD::table('Profile');
		$profile->load($profileId);

		$user->bind($data);

		$model = ES::model('Users');
		$newUser = $model->create($data, $user, $profile);

		if (!$newUser)
		{
			echo $model->getError();
			$user->setError($model->getError(), SOCIAL_MSG_ERROR);

			return $user;
		}

		else
		{
			$user = $newUser;

			// Reconstruct args
			$args = array(&$data, &$user);

			// Get the fields lib
			$fieldsLib = ES::fields();

			// @trigger onEditAfterSave
			$fieldsLib->trigger('onAdminEditAfterSave', SOCIAL_FIELDS_GROUP_USER, $fields, $args);

			// Bind the custom fields for the user.
			$user->bindCustomFields($data);

			// Approve user
			$user->approve(false);

			return $user;
		}
	}

	/**
	 * Create a random character generator for password
	 *
	 * @param   string  $uniquename  custom field unique name
	 *
	 * @return  int/false the field id
	 *
	 * @since    1.6
	 */
	public function getESFieldId($uniquename = "")
	{
		if ($uniquename)
		{
			$db = JFactory::getDbo();
			$query = $db->getQuery(true);

			$query->select($db->qn("id"));
			$query->from($db->qn("#__social_fields"));
			$query->where($db->qn("unique_key") . " = " . $db->q($uniquename));
			$db->setQuery($query);

			return $db->loadResult();
		}
	}

	/**
	 * Create a random character generator for password
	 *
	 * @param   string  $length  Default length
	 *
	 * @param   string  $chars   Default character string
	 *
	 * @return  string
	 *
	 * @since    1.6
	 */
	public function rand_str($length = 32, $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz1234567890')
	{
		// Length of character list
		$chars_length = (strlen($chars) - 1);

		// Start our string
		$string = $chars{rand(0, $chars_length)};

		// Generate random string
		for ($i = 1; $i < $length; $i = strlen($string))
		{
			// Grab a random character from our list
			$r = $chars{rand(0, $chars_length)};

			// Make sure the same two characters don't appear next to each other
			if ($r != $string{$i - 1})
			{
				$string .= $r;
			}
		}

		// Return the string
		return $string;
	}

	/**
	 * Function to send mail to registered user
	 *
	 * @param   array   $data            The form data
	 *
	 * @param   vachar  $randomPassword  randam password
	 *
	 * @param   vachar  $key             key
	 *
	 * @return userid
	 *
	 * @throws Exception
	 *
	 */
	public function SendMailNewUser($data, $randomPassword, $key)
	{
		$app = JFactory::getApplication();

		// Added to fetch data of user form
		$input = JFactory::getApplication()->input;

		$options = new JRegistry;
		$options->set('guestEmails', array($data['email']));
		$replacements = new stdClass;
		$user = new stdClass;

		$replacements->user->password = $randomPassword;
		$replacements->user->username = $data['username'];
		$replacements->user->name = $data['name'];
		$replacements->user->uname = $data['email'];
		$replacements->user->title = $data['title'];
		$replacements->agency->name = $data['agencyname'];

		$res = Tjnotifications::send("com_multiagency", $key, null, $replacements, $options);

		return true;
	}

	/**
	 * Function to send mail to registered user
	 *
	 * @param   INT  $multiagencyid  Multiagency id
	 * @param   INT  $courseid       Shika course id
	 *
	 * @return boolean
	 *
	 * @since 1.6
	 */
	public function isValidSubscription($multiagencyid, $courseid)
	{
		if ($multiagencyid && $courseid)
		{
			$db = JFactory::getDbo();
			$query = $db->getQuery(true);
			$query->select($db->quoteName(array('id')));
			$query->from($db->quoteName('#__tjmultiagency_licences'));
			$query->where($db->quoteName('multiagency_id') . ' = ' . $multiagencyid);
			$query->where($db->quoteName('course_id') . ' = ' . $courseid);

			// Check available seats
			$query->where($db->quoteName('total_seats') . ' > ' . $db->quoteName('used_seats'));

			// Check on expiration date get current date from php to avoid server timezone issue
			$currentdate = JHtml::date('now', 'Y-m-d', true);
			$query->where($db->quoteName('end_date') . ' >= ' . $db->quote($currentdate));
			$query->where($db->quoteName('start_date') . ' <= ' . $db->quote($currentdate));

			$db->setQuery($query);

			return ($db->loadResult()) ? true : false;
		}
	}

	/**
	 * This is to check the user in multiagency user or not
	 *
	 * @param   integer  $userId  The user id
	 *
	 * @return  boolean
	 *
	 * @since   1.6
	 */
	public function checkMultiagencyUser($userId, $agencyId)
	{
		if ($userId && $agencyId)
		{
			$result = RBACL::getRoleByUser($userId, 'com_multiagency', $agencyId);

			if (count($result) > 0 )
			{
				return true;
			}
		}

		return false;
	}

	/**
	 * Check if installed
	 *
	 * @param   String  $component  (string) name of component
	 *
	 * @return  if exit override view then return path
	 *
	 * @since 1.0
	 */
	public function Checkifinstalled($component)
	{
		$componentpath = JPATH_ROOT . '/components/' . $component;

		if (JFolder::exists($componentpath))
		{
			return 1;
		}
	}
	
	/**
	 * Check the mutiagency has unique title
	 *
	 * @return   Boolean
	 *
	 * @since    __DEPLOY__VERSION__
	 */
	public function checkUniqueMultiagency($title, $id)
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true);
		
		$query->select('tm.id');
		$query->from($db->qn('#__tjmultiagency_multiagency', 'tm'));
		$query->where('tm.title =' . $db->q($title));

		$db->setQuery($query);
		$result = $db->loadResult();
		
		if ($result && $id == 0)
		{
			return false;
		}

		if ($result == $id)
		{
			return true;
		}
	}
}
