<?php
/**
 * @version    SVN: <svn_id>
 * @package    Com_Multiagency
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2017 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later.
 */

// No direct access
defined('_JEXEC') or die;

/**
 * Multiagency controller class.
 *
 * @since  1.6
 */
class MultiagencyControllerMultiagencyForm extends JControllerForm
{
	/**
	 * Method to check out an item for editing and redirect to the edit form.
	 *
	 * @param   INT  $key     key
	 * @param   INT  $urlVar  urlVar
	 *
	 * @return void
	 *
	 * @since    1.6
	 */
	public function edit($key = null, $urlVar = null)
	{
		$app = JFactory::getApplication();

		// Get the previous edit id (if any) and the current edit id.
		$previousId = (int) $app->getUserState('com_multiagency.edit.multiagency.id');
		$editId     = $app->input->getInt('id', 0);

		// Set the user id for the user to edit in the session.
		$app->setUserState('com_multiagency.edit.multiagency.id', $editId);

		// Get the model.
		$model = $this->getModel('MultiagencyForm', 'MultiagencyModel');

		// Check out the item
		if ($editId)
		{
			$model->checkout($editId);
		}

		// Check in the previous user.
		if ($previousId)
		{
			$model->checkin($previousId);
		}

		$app->setUserState('com_multiagency.edit.multiagency.data', null);

		// Redirect to the edit screen.
		$this->setRedirect(JRoute::_('index.php?option=com_multiagency&view=multiagencyform&layout=edit&id=' . $editId, false));
	}

	/**
	 * Method to save a user's profile data.
	 *
	 * @param   INT  $key     key
	 * @param   INT  $urlVar  urlVar
	 *
	 * @return void
	 *
	 * @throws Exception
	 * @since  1.6
	 */
	public function save($key = null, $urlVar = null)
	{
		// Check for request forgeries.
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		// Initialise variables.
		$app   = JFactory::getApplication();
		$model = $this->getModel('MultiagencyForm', 'MultiagencyModel');

		// Get the user data.
		$data = JFactory::getApplication()->input->get('jform', array(), 'array');

		// Validate the posted data.
		$form = $model->getForm();

		if (!$form)
		{
			throw new Exception($model->getError(), 500);
		}

		// Validate the posted data.
		$data = $model->validate($form, $data);

		// Check for errors.
		if ($data === false)
		{
			// Get the validation messages.
			$errors = $model->getErrors();

			// Push up to three validation messages out to the user.
			for ($i = 0, $n = count($errors); $i < $n && $i < 3; $i++)
			{
				if ($errors[$i] instanceof Exception)
				{
					$app->enqueueMessage($errors[$i]->getMessage(), 'error');
				}
				else
				{
					$app->enqueueMessage($errors[$i], 'error');
				}
			}

			$input = $app->input;
			$jform = $input->get('jform', array(), 'ARRAY');

			// Save the data in the session.
			$app->setUserState('com_multiagency.edit.multiagency.data', $jform);

			// Redirect back to the edit screen.
			$id = (int) $app->getUserState('com_multiagency.edit.multiagency.id');
			$this->setRedirect(JRoute::_('index.php?option=com_multiagency&view=multiagencyform&layout=edit&id=' . $id, false));
		}

		$return = false;

		// Attempt to save the data.
		if (!empty($data))
		{
			$return = $model->save($data);
		}
		else
		{
			return false;
		}

		// Check for errors.
		if ($return === false)
		{
			// Save the data in the session.
			$app->setUserState('com_multiagency.edit.multiagency.data', $data);

			// Redirect back to the edit screen.
			$id = (int) $app->getUserState('com_multiagency.edit.multiagency.id');
			$this->setMessage(JText::sprintf($model->getError()), 'error');
			$this->setRedirect(JRoute::_('index.php?option=com_multiagency&view=multiagencyform&layout=edit&id=' . $id, false));
		}
		else
		{
			$model->checkin($return);

			// Clear the profile id from the session.
			$app->setUserState('com_multiagency.edit.multiagency.id', null);

			// Flush the data from the session.
			$app->setUserState('com_multiagency.edit.multiagency.data', null);

			// Redirect to the list screen.
			$this->setMessage(JText::_('COM_MULTIAGENCY_ITEM_SAVED_SUCCESSFULLY'));
			$menu = JFactory::getApplication()->getMenu();
			$item = $menu->getActive();
			$url  = 'index.php?option=com_multiagency&view=multiagences';
			$this->setRedirect(JRoute::_($url, false));
		}
	}

	/**
	 * Method to abort current operation
	 *
	 * @param   INT  $key  key
	 *
	 * @return void
	 *
	 * @throws Exception
	 */
	public function cancel($key = null)
	{
		$app = JFactory::getApplication();

		// Get the current edit id.
		$editId = (int) $app->getUserState('com_multiagency.edit.multiagency.id');

		// Get the model.
		$model = $this->getModel('MultiagencyForm', 'MultiagencyModel');

		// Check in the item
		if ($editId)
		{
			$model->checkin($editId);
		}

		$menu = JFactory::getApplication()->getMenu();
		$item = $menu->getActive();
		$url  = (empty($item->link) ? 'index.php?option=com_multiagency&view=multiagences' : $item->link);
		$this->setRedirect(JRoute::_($url, false));
	}

	/**
	 * Method to remove data
	 *
	 * @return void
	 *
	 * @throws Exception
	 *
	 * @since 1.6
	 */
	public function remove()
	{
		$app   = JFactory::getApplication();
		$model = $this->getModel('MultiagencyForm', 'MultiagencyModel');
		$pk    = $app->input->getInt('id');

		// Attempt to save the data
		try
		{
			$return = $model->delete($pk);

			// Check in the profile
			$model->checkin($return);

			// Clear the profile id from the session.
			$app->setUserState('com_multiagency.edit.multiagency.id', null);

			$menu = $app->getMenu();
			$item = $menu->getActive();

			// Redirect to the list screen
			$this->setMessage(JText::_('COM_MULTIAGENCY_MULTIAGENCY_DELETED_SUCCESSFULLY'));
			$this->setRedirect(JRoute::_('index.php?option=com_multiagency&view=multiagences', false));

			// Flush the data from the session.
			$app->setUserState('com_multiagency.edit.multiagency.data', null);
		}
		catch (Exception $e)
		{
			$errorType = ($e->getCode() == '404') ? 'error' : 'warning';
			$this->setMessage($e->getMessage(), $errorType);
			$this->setRedirect('index.php?option=com_multiagency&view=multiagences');
		}
	}

	/**
	 * Method to Get region.
	 *
	 * @return bool
	 *
	 * @since 1.6
	 */
	public function getRegions()
	{
		$path = JPATH_SITE . '/components/com_tjfields/helpers/geo.php';

		if (!class_exists('tmtTestsHelper'))
		{
			// Require_once $path
			JLoader::register('TjGeoHelper', $path);
			JLoader::load('TjGeoHelper');
		}

		$tjGeoHelper = TjGeoHelper::getInstance('TjGeoHelper');
		$input = JFactory::getApplication()->input;
		$country_id = $input->get('country_id', '0', 'INT');

		$defaultState = array();
		$defaultState['id'] = '';
		$defaultState['region'] = JText::_('COM_MULTIAGENCY_SELECT_REGION');
		$stateList = (array) $tjGeoHelper->getRegionList($country_id);
		$stateList = array_merge(array($defaultState), $stateList);

		echo JHtml::_('select.genericlist', $stateList, 'jform[state_id]', 'class="chzn-done" size="1"', 'id', 'region', '', 'jform_state_id');

		jexit();
	}
}
