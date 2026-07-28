<?php
/**
 * @package     Multiagency
 * @subpackage  com_multiagency
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\AdminModel;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\Registry\Registry;
use Joomla\Utilities\ArrayHelper;
use Joomla\CMS\User\UserHelper;
use Joomla\CMS\Plugin\PluginHelper;

/**
 * User model.
 *
 * @since  __DEPLOY_VERSION__
 */
class MultiagencyModelUser extends AdminModel
{
	/**
	 * @var      string    The prefix to use with controller messages.
	 * @since    __DEPLOY_VERSION__
	 */
	protected $text_prefix = 'COM_MULTIAGENCY';

	/**
	 * @var  MultiagencyLicence  Item data
	 * @since  __DEPLOY_VERSION__
	 */
	protected $item = null;

	/**
	 * Returns a reference to the a Table object, always creating it.
	 *
	 * @param   string  $type    The table type to instantiate
	 * @param   string  $prefix  A prefix for the table class name. Optional.
	 * @param   array   $config  Configuration array for model. Optional.
	 *
	 * @return    Table    A database object
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function getTable($type = 'User', $prefix = 'MultiagencyTable', $config = array())
	{
		return Table::getInstance($type, $prefix, $config);
	}

	/**
	 * Method to get the record form.
	 *
	 * @param   array    $data      An optional array of data for the form to interogate.
	 * @param   boolean  $loadData  True if the form is to load its own data (default case), false if not.
	 *
	 * @return  Joomla\CMS\Form\Form  A Form object on success, false on failure
	 *
	 * @since    __DEPLOY_VERSION__
	 */
	public function getForm($data = array(), $loadData = true)
	{
		$form = $this->loadForm(
			'com_multiagency.user', 'user',
			array('control' => 'jform',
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
	 * @return   array  The data for the form.
	 *
	 * @since    __DEPLOY_VERSION__
	 */
	protected function loadFormData()
	{
		$data = Factory::getApplication()->getUserState('com_multiagency.edit.user.data', array());

		if (empty($data))
		{
			$data = $this->getItem();
		}

		return $data;
	}

	/**
	 * Method to get a single record.
	 *
	 * @param   integer  $id  The id of the primary key.
	 *
	 * @return  MultiagencyLicence  Multiagency licence object
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function getItem($id = null)
	{
		if ($this->item === null)
		{
			$this->item = false;

			if (empty($id))
			{
				$id = $this->getState('user.id');
			}

			Table::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_subusers/tables');
			$tableInstance = Table::getInstance('user', 'subusersTable');

			// Get a level row instance.
			$table = $this->getTable();
			
			$tableInstance->load($id);

			// Attempt to load the row.
			if ($tableInstance !== false && $tableInstance->load($id))
			{
				$user = Factory::getUser();
				$id   = $table->id;
				$canEdit = $user->authorise('core.edit', 'com_multiagency') || $user->authorise('core.create', 'com_multiagency');

				if (!$canEdit && $user->authorise('core.edit.own', 'com_multiagency'))
				{
					$canEdit = $user->id == $tableInstance->created_by;
				}

				if (!$canEdit)
				{
					throw new Exception(Text::_('JERROR_ALERTNOAUTHOR'), 500);
				}

				// Check published state.
				//~ if ($published = $this->getState('filter.published'))
				//~ {
					//~ if ($tableInstance->state != $published)
					//~ {
						//~ return $this->item;
					//~ }
				//~ }

				// Convert the Table to a clean CMSObject.
				$properties  = $tableInstance->getProperties(1);
				$this->item = ArrayHelper::toObject($properties, 'JObject');

				$app = Factory::getApplication();
				$multiAgencyId = $app->input->get('multiagency_id');
				$roleId = $app->input->get('agency_role');
				
				if ($multiAgencyId && $roleId)
				{
					Table::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_subusers/tables');
					$tableInstance = Table::getInstance('user', 'ubusersTable');
					$tableInstance->load(array('user_id' => (int) $id, 'client_id' => (int) $multiAgencyId, 'role_id' => $roleId));
				}

				if (!empty($tableInstance->id))
				{
					$user = Factory::getUser($tableInstance->user_id);
					$this->item->name = $user->name;
					$this->item->email = $user->email;
					$this->item->multiagency_id = $tableInstance->client_id;
					$this->item->agency_role = $tableInstance->role_id;
				}
			}
		}

		return $this->item;
	}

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
		
		parent::populateState();
	}
	/**
	 * Method to save the form data.
	 *
	 * @param   array  $data  The form data
	 *
	 * @return bool
	 *
	 * @throws Exception
	 * @since __DEPLOY_VERSION__
	 */
	public function save($data)
	{	
		$params = ComponentHelper::getParams('com_multiagency');
		$helperPath = JPATH_COMPONENT_SITE . '/helpers/multiagency.php';

		/** @var $userImportModel MultiagencyModelUserImport */
		//~ $userImportModel = Multiagency::model('UserImport');
		$application = Factory::getApplication();

		if (!class_exists('MultiagencyFrontendHelpers'))
		{
			JLoader::register('MultiagencyFrontendHelpers', $helperPath);
			JLoader::load('MultiagencyFrontendHelpers');
		}

		$helperObject = new MultiagencyFrontendHelpers;

		$data['username'] = $data['email'];
		$data['name'] = $data['name'];
		$data['requireReset'] = 1;

		$db = Factory::getDBO();
		$query = $db->getQuery(true);
		$query->select('id');
		$query->from($db->quoteName('#__users'));
		$query->where($db->quoteName('email') . '=' . $db->quote($data['email']));
		$db->setQuery($query);
		$userexist = $db->loadResult();

		if (!$userexist)
		{
			$data['password'] = UserHelper::genRandomPassword();

			$userid = $helperObject->createnewuser($data, $data['password']);
		}
		else
		{
			// Update user name
			$data['id'] = $userexist;
			$userid = $helperObject->createnewuser($data, $data['password']);
		}

		if ($userid->id)
		{
			
			PluginHelper::importPlugin('system');

			Table::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_multiagency/tables');
			$multiagencyTable = Table::getInstance('multiagency', 'MultiagencyTable');
			$multiagencyTable->load(array('id' => (int) $data['multiagency_id']));

			$userAssigned = Factory::getApplication()->triggerEvent('checkUserAssigned', array($userid->id, $data['multiagency_id'], $data['agency_role']));

			$result = Factory::getApplication()->triggerEvent('assignUser', array($userid->id, $data['multiagency_id'], $data['agency_role']));
			
			if (!$result[0])
			{
				$this->setError(Text::_('COM_MULTIAGENCY_REGISTRATION_USER_ALREADY_ASSIGNED'));
			
				return false;
			}

			if (empty($userAssigned[0]))
			{
				Table::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_subusers/tables');
				$agencyTable = Table::getInstance('multiagency', 'MultiagencyTable');
				$agencyTable->load(array('id' => $data['multiagency_id']));
				$data['agencyname'] = $agencyTable->title;
	
				$key = "agency-user-registration";
				$helperObject->SendMailNewUser($data, $data['password'], $key);
			}

			if ($result[0])
			{
				if (ComponentHelper::getComponent('com_subusers', true)->enabled)
				{
					Table::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_subusers/tables');
					$subuserTable = Table::getInstance('user', 'SubusersTable');
					$subuserTable->load(array('user_id' => $userid->id, 'client_id' => $data['multiagency_id'], 'client' => 'com_multiagency'));

					if ($subuserTable->id)
					{
						$this->setState('user.id', $subuserTable->id);
					}
				}
			}

			return true;
		}
		else
		{
			$this->setError(Text::_('COM_MULTIAGENCY_REGISTRATION_USER_ALREADY_ASSIGNED'));
			
			return false;
		}

		return true;
	}
}
