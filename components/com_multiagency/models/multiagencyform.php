<?php
/**
 * @version    SVN: <svn_id>
 * @package    Com_Multiagency
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2017 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later.
 */

// No direct access.
defined('_JEXEC') or die();

jimport('joomla.application.component.modelform');
jimport('joomla.event.dispatcher');
jimport('techjoomla.tjnotifications.tjnotifications');

use Joomla\Utilities\ArrayHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Language\Text;

/**
 * Multiagency model.
 *
 * @since  1.6
 */
class MultiagencyModelMultiagencyForm extends JModelForm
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

		$pk = $app->input->getInt('id');

		$this->setState('multiagency.id', $pk);

		// Load the parameters.
		$params = $app->getParams();
		$params_array = $params->toArray();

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
				$id = $this->getState('multiagency.id');
			}

			// Get a level row instance.
			$table = $this->getTable();

			// Attempt to load the row.
			if ($table !== false && $table->load($id))
			{
				$user = JFactory::getUser();
				$id = $table->id;

				if ($id)
				{
					if ($user->authorise('core.edit', 'com_multiagency.multiagency.' . $id) ||$user->authorise('core.create', 'com_multiagency.multiagency.' . $id))
					{
						$canEdit = true;
					}
				}
				else
				{
					$canEdit = $user->authorise('core.edit', 'com_multiagency') || $user->authorise('core.create', 'com_multiagency');
				}

				if (! $canEdit && $user->authorise('core.edit.own', 'com_multiagency.multiagency.' . $id))
				{
					$canEdit = $user->id == $table->created_by;
				}

				if (! $canEdit)
				{
					throw new Exception(JText::_('JERROR_ALERTNOAUTHOR'), 500);
				}

				// Check published state.
				if ($published = $this->getState('filter.published'))
				{
					if (isset($table->state) && $table->state != $published)
					{
						return $this->item;
					}
				}

				// Convert the JTable to a clean JObject.
				$properties = $table->getProperties(1);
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
	public function getTable($type = 'Multiagency', $prefix = 'MultiagencyTable', $config = array())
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
	public function getItemIdByAlias($alias)
	{
		$table = $this->getTable();

		$table->load(
		array
		(
			'alias' => $alias
		)
		);

		return $table->id;
	}

	/**
	 * Method to check in an item.
	 *
	 * @param   integer  $id  The id of the row to check out.
	 *
	 * @return  boolean True on success, false on failure.
	 *
	 * @since    1.6
	 */
	public function checkin($id = null)
	{
		// Get the id.
		$id = (! empty($id)) ? $id : (int) $this->getState('multiagency.id');

		if ($id)
		{
			// Initialise the table
			$table = $this->getTable();

			// Attempt to check the row in.
			if (method_exists($table, 'checkin'))
			{
				if (! $table->checkin($id))
				{
					return false;
				}
			}
		}

		return true;
	}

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
		$id = (! empty($id)) ? $id : (int) $this->getState('multiagency.id');

		if ($id)
		{
			// Initialise the table
			$table = $this->getTable();

			// Get the current user object.
			$user = JFactory::getUser();

			// Attempt to check the row out.
			if (method_exists($table, 'checkout'))
			{
				if (! $table->checkout($user->get('id'), $id))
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
		$form = $this->loadForm('com_multiagency.multiagency', 'multiagencyform', array(
			'control' => 'jform', 'load_data' => $loadData)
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
		$data = JFactory::getApplication()->getUserState('com_multiagency.edit.multiagency.data', array());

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

		if (! class_exists('MultiagencyFrontendHelpers'))
		{
			// Require_once $path;
			JLoader::register('MultiagencyFrontendHelpers', $helperPath);
			JLoader::load('MultiagencyFrontendHelpers');
		}

		$helperObject = new MultiagencyFrontendHelpers;

		$user = clone JFactory::getUser();

		$id = (! empty($data['id'])) ? $data['id'] : (int) $this->getState('multiagency.id');

		// If there is multiagency id no need to create user
		if ($id)
		{
			$state = (! empty($data['state'])) ? 1 : 0;
			$user = JFactory::getUser();
			$core_edit = $user->authorise('core.edit', 'com_multiagency.multiagency.' . $id);
			$authorised = $user->authorise('core.edit.own', 'com_multiagency.multiagency.' . $id);

			// Check the user can edit this item
			if ($core_edit || $authorised)
			{
				$authorised = true;
			}

			if ($authorised !== true)
			{
				throw new Exception(JText::_('JERROR_ALERTNOAUTHOR'), 403);

				return false;
			}

			if (!$helperObject->checkUniqueMultiagency($data['title'], $data['id']))
			{
				$this->setError(Text::_("COM_MULTIAGENCY_TITLE_UNIQUE_FAILED"));

				return false;
			}

			$table = $this->getTable();

			if ($table->save($data) === true)
			{
				return $table->id;
			}
			else
			{
				return false;
			}
		}
		else
		{
			if (!$helperObject->checkUniqueMultiagency($data['title'], $data['id']))
			{
				$this->setError(Text::_("COM_MULTIAGENCY_TITLE_UNIQUE_FAILED"));

				return false;
			}

			// Get random password
			$randomPassword = $helperObject->rand_str(6);

			$data['password'] = $randomPassword;
			$data['username'] = $data['email'];
			$data['name'] = $data['first_name'] . " " . $data['last_name'];
			$data['requireReset'] = 1;

			switch ($params->get('social_integration', '', 'STRING'))
			{
				case "easysocial":
					$userobj = $helperObject->createESuser($data);
					break;
				default:
					$userobj = $helperObject->createnewuser($data, $randomPassword);
			}

			$managerId = $userobj->id;

			if (! empty($managerId))
			{
				$data['username'] = $data['email'];

				// Handle the case if group id set in config
				if ($groupId)
				{
					JUserHelper::addUserToGroup($userobj->id, $groupId);
				}

				$id = (! empty($data['id'])) ? $data['id'] : (int) $this->getState('multiagency.id');
				$state = (! empty($data['state'])) ? 1 : 0;
				$user = JFactory::getUser();

				// Check the user can create new items in this section
				$authorised = $user->authorise('core.create', 'com_multiagency');

				if ($authorised !== true)
				{
					throw new Exception(JText::_('JERROR_ALERTNOAUTHOR'), 403);

					return false;
				}

				$table = $this->getTable();

				$data['manager_id'] = $managerId;
				$user->set('manager_id', $data['manager_id']);

				if ($table->save($data) === true)
				{
					
					PluginHelper::importPlugin('system');

					// Save cluster after agency save
					Factory::getApplication()->triggerEvent('onAfterCreateAgency', array($table->id));

					// Send password via mail
					$key = "climate";
					$helperObject->SendMailNewUser($data, $randomPassword, $key);

					return $table->id;
				}
				else
				{
					return false;
				}
			}
			else
			{
				if ($userobj->getError() === JText::_("JLIB_DATABASE_ERROR_USERNAME_INUSE"))
				{
					$this->setError(JText::_("JLIB_DATABASE_ERROR_EMAIL_INUSE"));

					return false;
				}

				$this->setError($userobj->getError());

				return false;
			}
		}
	}

	/**
	 * Method to delete data
	 *
	 * @param   int  $pk  Item primary key
	 *
	 * @return  int  The id of the deleted item
	 *
	 * @throws Exception
	 *
	 * @since 1.6
	 */
	public function delete($pk)
	{
		$user = JFactory::getUser();

		JModelLegacy::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_multiagency/models', 'multiagences');
		$MultiagencyModel = JModelLegacy::getInstance('Multiagences', 'MultiagencyModel');
		$managerId = $MultiagencyModel->getuserId($pk);
		$instance = JUser::getInstance($managerId);
		$instance->delete();

		if (empty($pk))
		{
			$pk = (int) $this->getState('multiagency.id');
		}

		if ($pk == 0 || $this->getData($pk) == null)
		{
			throw new Exception(JText::_('COM_MULTIAGENCY_ITEM_DOESNT_EXIST'), 404);
		}

		if ($user->authorise('core.delete', 'com_multiagency.multiagency.' . $id) !== true)
		{
			throw new Exception(JText::_('JERROR_ALERTNOAUTHOR'), 403);
		}

		$table = $this->getTable();

		if ($table->delete($pk) !== true)
		{
			throw new Exception(JText::_('JERROR_FAILED'), 501);
		}

		return $pk;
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
	 * Get list of multiagency managers
	 *
	 * @return bool
	 */
	public function getMultiagencyManagers()
	{
		$app = JFactory::getApplication();
		$this->params = $app->getParams('com_multiagency');

		// Create a new query object
		$db = $this->getDbo();
		$query = $db->getQuery(true);

		// Select the required fields from the table.
		$query->select('a.*');
		$query->from($db->quoteName('#__users') . ' AS a');
		$query->where($db->quoteName('a.block') . '= 0');

		$multiagencyManagerGroup = $this->params->get('multiagency_manager_group');

		if (! empty($multiagencyManagerGroup))
		{
			$query->join('LEFT', '#__user_usergroup_map AS map2 ON map2.user_id = a.id');

			if ($multiagencyManagerGroup)
			{
				$query->where('map2.group_id = ' . (int) $multiagencyManagerGroup);
			}
		}

		$db->setQuery($query);

		return $db->loadObjectList();
	}

	/**
	 * Method to inject field attributes in jform object
	 *
	 * @param   Integer  $form   form
	 * @param   String   $data   form
	 * @param   String   $group  group
	 *
	 * @return  Boolean
	 *
	 * @since	1.6
	 */
	protected function preprocessForm(JForm $form, $data, $group = 'content')
	{
		$path = JPATH_SITE . '/components/com_multiagency/models/forms/multiagencyUser.xml';
		$form->loadFile($path, true);

		// Trigger the default form events.
		parent::preprocessForm($form, $data, $group);
	}
}
