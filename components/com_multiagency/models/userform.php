<?php
/**
 * @version    CVS: 1.0.0
 * @package    Com_Multiagency
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2017 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access.
defined('_JEXEC') or die;

jimport('joomla.application.component.modelform');
jimport('joomla.event.dispatcher');

jimport('techjoomla.tjnotifications.tjnotifications');
use Joomla\Utilities\ArrayHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Table\Table;

/**
 * Subusers model.
 *
 * @since  1.6
 */

class MultiagencyModelUserForm extends JModelForm
{
	private $item = null;

	/**
	 * Method to auto-populate the model state.
	 *
	 * Note. Calling getState in this method will result in recursion.
	 *
	 * @return void
	 *
	 * @since  1.6
	 */
	protected function populateState()
	{
		$app = JFactory::getApplication('com_multiagency');

		// Load state from the request userState on edit or from the passed variable on default
		if (JFactory::getApplication()->input->get('layout') == 'edit')
		{
			$id = JFactory::getApplication()->getUserState('com_multiagency.edit.user.id');
		}
		else
		{
			$id = JFactory::getApplication()->input->get('id');
			JFactory::getApplication()->setUserState('com_multiagency.edit.user.id', $id);
		}

		$this->setState('user.id', $id);

		// Load the parameters.
		$params       = $app->getParams();
		$params_array = $params->toArray();

		if (isset($params_array['item_id']))
		{
			$this->setState('user.id', $params_array['item_id']);
		}

		$this->setState('params', $params);
	}

	/**
	 * Method to get an ojbect.
	 *
	 * @param   integer  $id  The id of the object to get.
	 *
	 * @return Object|boolean Object on success, false on failure.
	 *
	 * @throws Exception
	 */
	public function &getData($id = null)
	{
		if ($this->item === null)
		{
			$this->item = false;

			if (empty($id))
			{
				$id = $this->getState('user.id');
			}

			// Get a level row instance.
			$table = $this->getTable();

			// Attempt to load the row.
			if ($table !== false && $table->load($id))
			{
				$user = JFactory::getUser();
				$id   = $table->id;
				$canEdit = $user->authorise('core.edit', 'com_multiagency') || $user->authorise('core.create', 'com_multiagency');

				if (!$canEdit && $user->authorise('core.edit.own', 'com_multiagency'))
				{
					$canEdit = $user->id == $table->created_by;
				}

				if (!$canEdit)
				{
					throw new Exception(JText::_('JERROR_ALERTNOAUTHOR'), 500);
				}

				// Check published state.
				if ($published = $this->getState('filter.published'))
				{
					if ($table->state != $published)
					{
						return $this->item;
					}
				}

				// Convert the JTable to a clean JObject.
				$properties  = $table->getProperties(1);
				$this->item = ArrayHelper::toObject($properties, 'JObject');
			}
		}

		return $this->item;
	}

	/**
	 * Method to get the table
	 *
	 * @param   string  $type    Name of the JTable class
	 * @param   string  $prefix  Optional prefix for the table class name
	 * @param   array   $config  Optional configuration array for JTable object
	 *
	 * @return  JTable|boolean JTable if found, boolean false on failure
	 */
	public function getTable($type = 'User', $prefix = 'MultiagencyTable', $config = array())
	{
		$this->addTablePath(JPATH_ADMINISTRATOR . '/components/com_multiagency/tables');

		return JTable::getInstance($type, $prefix, $config);
	}

	/**
	 * Get an item by alias
	 *
	 * @param   string  $alias  Alias string
	 *
	 * @return int Element id
	 */
	/*public function getItemIdByAlias($alias)
	{
		$table = $this->getTable();

		$table->load(array('alias' => $alias));

		return $table->id;
	}*/

	/**
	 * Method to check in an item.
	 *
	 * @param   integer  $id  The id of the row to check out.
	 *
	 * @return  boolean True on success, false on failure.
	 *
	 * @since    1.6
	 */
	/*public function checkin($id = null)
	{
		Get the id.
		$id = (!empty($id)) ? $id : (int) $this->getState('user.id');

		if ($id)
		{
			Initialise the table
			$table = $this->getTable();

			Attempt to check the row in.
			if (method_exists($table, 'checkin'))
			{
				if (!$table->checkin($id))
				{
					return false;
				}
			}
		}

		return true;
	}*/

	/**
	 * Method to check out an item for editing.
	 *
	 * @param   integer  $id  The id of the row to check out.
	 *
	 * @return  boolean True on success, false on failure.
	 *
	 * @since    1.6
	 */
	public function checkout($id = null)
	{
		// Get the user id.
		$id = (!empty($id)) ? $id : (int) $this->getState('user.id');

		if ($id)
		{
			// Initialise the table
			$table = $this->getTable();

			// Get the current user object.
			$user = JFactory::getUser();

			// Attempt to check the row out.
			if (method_exists($table, 'checkout'))
			{
				if (!$table->checkout($user->get('id'), $id))
				{
					return false;
				}
			}
		}

		return true;
	}

	/**
	 * Method to get the profile form.
	 *
	 * The base form is loaded from XML
	 *
	 * @param   array    $data      An optional array of data for the form to interogate.
	 * @param   boolean  $loadData  True if the form is to load its own data (default case), false if not.
	 *
	 * @return    JForm    A JForm object on success, false on failure
	 *
	 * @since    1.6
	 */
	public function getForm($data = array(), $loadData = true)
	{
		// Get the form.
		$form = $this->loadForm('com_multiagency.user', 'userform', array(
			'control'   => 'jform',
			'load_data' => $loadData
			)
		);

		if (empty($form))
		{
			return false;
		}

		return $form;
	}

	/**
	 * Method to get the data that should be injected in the form.
	 *
	 * @return    mixed    The data for the form.
	 *
	 * @since    1.6
	 */
	protected function loadFormData()
	{
		$data = JFactory::getApplication()->getUserState('com_multiagency.edit.user.data', array());

		if (empty($data))
		{
			$data = $this->getData();
		}

		return $data;
	}

	/**
	 * Method to save the form data.
	 *
	 * @param   array  $data  The form data
	 *
	 * @return bool
	 *
	 * @throws Exception
	 * @since 1.6
	 */
	public function save($data)
	{
		$app = JFactory::getApplication();
		$params = JComponentHelper::getParams('com_multiagency');
		$groupId = $params['multiagency_manager_group'];
		$helperPath = JPATH_COMPONENT_SITE . '/helpers/multiagency.php';
		$user = clone JFactory::getUser();

		if (!class_exists('MultiagencyFrontendHelpers'))
		{
			// Require_once $path;
			JLoader::register('MultiagencyFrontendHelpers', $helperPath);
			JLoader::load('MultiagencyFrontendHelpers');
		}

		$helperObject = new MultiagencyFrontendHelpers;

		$data['username'] = $data['email'];
		$data['name'] = $data['first_name'] . " " . $data['last_name'];
		$data['requireReset'] = 1;

		// JUserHelper::addUserToGroup($userId->id, $groupId);
		//~ $id    = (!empty($data['id'])) ? $data['id'] : (int) $this->getState('user.id');
		$state = (!empty($data['state'])) ? 1 : 0;
		$user  = JFactory::getUser();
		$userId = JFactory::getUser()->id;

		// Added to fetch data of user form
		$input = JFactory::getApplication()->input;

		$formData = new JRegistry($input->get('jform', '', 'array'));

		//~ if ($id)
		//~ {
			//~ // Check the user can edit this item
			//~ $authorised = $user->authorise('core.edit', 'com_multiagency') || $authorised = $user->authorise('core.edit.own', 'com_multiagency');

			//~ if ($user->authorise('core.edit.state', 'com_multiagency') !== true && $state == 1)
			//~ {
				//~ // The user cannot edit the state of the item.
				//~ $data['state'] = 0;
			//~ }
		//~ }
		//~ else
		//~ {
			//~ // Check the user can create new items in this section
			//~ $authorised = $user->authorise('core.create', 'com_multiagency');

			//~ if ($user->authorise('core.edit.state', 'com_multiagency') !== true && $state == 1)
			//~ {
				//~ // The user cannot edit the state of the item.
				//~ $data['state'] = 0;
			//~ }
		//~ }

		//~ if ($authorised !== true)
		//~ {
			//~ throw new Exception(JText::_('JERROR_ALERTNOAUTHOR'), 403);
		//~ }

		// Joomla user entry

		$db = JFactory::getDBO();
		$query = $db->getQuery(true);
		$query->select('id');
		$query->from($db->quoteName('#__users'));
		$query->where($db->quoteName('email') . '=' . $db->quote($formData->get('email', '', 'STRING')));
		$this->_db->setQuery($query);
		$userexist = $this->_db->loadResult();

		if (!$userexist)
		{
			// Generate the random password & create a new user
				$randomPassword = $helperObject->rand_str(6);
				$data['password'] = $randomPassword;

				switch ($params->get('social_integration', '', 'STRING'))
				{
					case "easysocial":
						$userid = $helperObject->createESuser($data);
						break;
					default:
						$userid = $helperObject->createnewuser($data, $randomPassword);
				}
		}
		else
		{
			$application = JFactory::getApplication();
			JModelLegacy::addIncludePath(JPATH_SITE . '/components/com_multiagency/models/userimport.php');
			$MultiagencyModelUserImport = JModelLegacy::getInstance('UserImport', 'MultiagencyModel');

			
			PluginHelper::importPlugin('system');

			$userAssigned = Factory::getApplication()->triggerEvent('checkUserAssigned', array($userexist, $data['multiagency_id'], $data['agency_role']));

			if ($userAssigned[0])
			{
				$application->enqueueMessage(JText::_('COM_MULTIAGENCY_REGISTRATION_USER_EXIST'), 'error');

				return false;
			}
			else
			{
				if ($userexist)
				{
					
					PluginHelper::importPlugin('system');

					$result = Factory::getApplication()->triggerEvent('assignUser', array($userexist, $data['multiagency_id'], $data['agency_role']));

					if (!$result[0])
					{
						$application->enqueueMessage(JText::_('COM_MULTIAGENCY_REGISTRATION_USER_EXIST'), 'error');

						return false;
					}

					// Insert the object into the hierarchy_user profile table.
					//~ $userAssign = $MultiagencyModelUserImport->assignUser($userexist);
					$application->enqueueMessage(JText::_('COM_MULTIAGENCY_REGISTRATION_USER_ASSIGNED'), 'Success');

					return $userExistId;
				}
			}
		}

		// Enter data into the hierarchy_users table
		$table = $this->getTable();

		if ($userid->id)
		{
			$application = JFactory::getApplication();
			//~ $userdata = new stdClass;
			//~ $userdata->id = '';
			//~ $userdata->asset_id = '0';
			//~ $userdata->subuser_id = $userid->id;
			//~ $userdata->user_id = $userId;

			// Insert the object into the hierarchy_user profile table.
			//~ $result_hierarchy_users = JFactory::getDBO()->insertObject('#__hierarchy_users', $userdata);

			
			PluginHelper::importPlugin('system');

			$result = Factory::getApplication()->triggerEvent('assignUser', array($userid->id, $data['multiagency_id'], $data['agency_role']));
			
			if (!$result[0])
			{
				$application->enqueueMessage(JText::_('COM_MULTIAGENCY_REGISTRATION_USER_EXIST'), 'error');

				return false;
			}
			
			// Send password via mail
			Table::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_subusers/tables');
			$agencyTable = Table::getInstance('multiagency', 'MultiagencyTable');
			$agencyTable->load(array('id' => $data['multiagency_id']));
			$data['agencyname'] = $agencyTable->title;

			$key = "agency-user-registration";
			$helperObject->SendMailNewUser($data, $randomPassword, $key);

			// Redirect to the list screen.
			$application->enqueueMessage(JText::_('COM_USER_ITEM_SAVED_SUCCESSFULLY'), 'Success');

			return $userid->id;
		}
		else
		{
			return false;
		}
	}

	/**
	 * Check if data can be saved
	 *
	 * @return bool
	 */
	public function getCanSave()
	{
		$table = $this->getTable();

		return $table !== false;
	}

	/**
	 * To check if entered is valid email address
	 *
	 * @param   string  $emailId  Eamilid
	 *
	 * @return  boolean
	 *
	 * @since    1.6
	 */
	public function validateEmail($emailId)
	{
		$query = "SELECT id FROM #__users WHERE email = '" . $emailId . "'";
		$this->_db->setQuery($query);
		$userexist = $this->_db->loadResult();
		$userid = "";

		if ($userexist)
		{
			return true;
		}
		else
		{
			return false;
		}
	}

	/**
	 * To check if entered is valid user name
	 *
	 * @param   string  $userName  Eamilid
	 *
	 * @return  boolean
	 *
	 * @since    1.6
	 */
	public function validateUserName($userName)
	{
		$query	= "SELECT id FROM #__users WHERE username = '" . $userName . "'";
		$this->_db->setQuery($query);
		$userexists = $this->_db->loadResult();
		$userid = "";

		if ($userexists)
		{
			return true;
		}
		else
		{
			return false;
		}
	}
}
