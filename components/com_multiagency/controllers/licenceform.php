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
 * Licence controller class.
 *
 * @since  1.6
 */
class MultiagencyControllerLicenceForm extends JControllerForm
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
		$previousId = (int) $app->getUserState('com_multiagency.edit.licence.id');
		$editId     = $app->input->getInt('id', 0);

		// Set the user id for the user to edit in the session.
		$app->setUserState('com_multiagency.edit.licence.id', $editId);

		// Get the model.
		$model = $this->getModel('LicenceForm', 'MultiagencyModel');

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

		// Redirect to the edit screen.
		$this->setRedirect(JRoute::_('index.php?option=com_multiagency&view=licenceform&layout=edit', false));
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
		$model = $this->getModel('LicenceForm', 'MultiagencyModel');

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
					$app->enqueueMessage($errors[$i]->getMessage(), 'warning');
				}
				else
				{
					$app->enqueueMessage($errors[$i], 'warning');
				}
			}

			$input = $app->input;
			$jform = $input->get('jform', array(), 'ARRAY');

			// Save the data in the session.
			$app->setUserState('com_multiagency.edit.licence.data', $jform);

			// Redirect back to the edit screen.
			$id = (int) $app->getUserState('com_multiagency.edit.licence.id');
			$this->setRedirect(JRoute::_('index.php?option=com_multiagency&view=licenceform&layout=edit&id=' . $id, false));
		}

		// Attempt to save the data.
		$return = $model->save($data);

		// Check for errors.
		if ($return === false)
		{
			// Save the data in the session.
			$app->setUserState('com_multiagency.edit.licence.data', $data);

			// Redirect back to the edit screen.
			$id = (int) $app->getUserState('com_multiagency.edit.licence.id');
			$this->setMessage(JText::sprintf('Save failed', $model->getError()), 'warning');
			$this->setRedirect(JRoute::_('index.php?option=com_multiagency&view=licenceform&layout=edit&id=' . $id, false));
		}

		$itemId = $app->getMenu()->getActive()->id;

		// Redirect back to the list screen.
		$this->setMessage(JText::sprintf('COM_LICENCE_ITEM_SAVED_SUCCESSFULLY', $model->getError()), 'Success');
		$this->setRedirect(JRoute::_('index.php?option=com_multiagency&view=licences&Itemid=' . $itemId, false));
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
		$editId = (int) $app->getUserState('com_multiagency.edit.licence.id');

		// Get the model.
		$model = $this->getModel('LicenceForm', 'MultiagencyModel');

		// Check in the item
		if ($editId)
		{
			$model->checkin($editId);
		}

		$menu = JFactory::getApplication()->getMenu();
		$item = $menu->getActive();
		$url  = (empty($item->link) ? 'index.php?option=com_multiagency&view=licences' : $item->link);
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
		$model = $this->getModel('LicenceForm', 'MultiagencyModel');
		$pk    = $app->input->getInt('id');

		// Attempt to save the data
		try
		{
			$return = $model->delete($pk);

			// Check in the profile
			$model->checkin($return);

			// Clear the profile id from the session.
			$app->setUserState('com_multiagency.edit.licence.id', null);

			$menu = $app->getMenu();
			$item = $menu->getActive();
			$url = (empty($item->link) ? 'index.php?option=com_multiagency&view=licences' : $item->link);

			// Redirect to the list screen
			$this->setMessage(JText::_('COM_LICENCE_ITEM_DELETED_SUCCESSFULLY'));
			$this->setRedirect(JRoute::_($url, false));

			// Flush the data from the session.
			$app->setUserState('com_multiagency.edit.licence.data', null);
		}
		catch (Exception $e)
		{
			$errorType = ($e->getCode() == '404') ? 'error' : 'warning';
			$this->setMessage($e->getMessage(), $errorType);
			$this->setRedirect('index.php?option=com_multiagency&view=licences');
		}
	}

	/**
	 * Method check if licence is present
	 *
	 * @return boolean
	 *
	 * @throws Exception
	 */
	public function checkcourse()
	{
		$app = JFactory::getApplication();
		$managerId = $app->input->getInt('userId');
		$courseId = $app->input->getInt('courseId');

		if ($managerId && $courseId)
		{
			$db = JFactory::getDbo();
			$query = $db->getQuery(true);
			$query->select('id');
			$query->from($db->quoteName('#__tjmultiagency_licences'));
			$query->where($db->quoteName('multiagency_id') . '=' . $db->quote($managerId));
			$query->where($db->quoteName('course_id') . '=' . $db->quote($courseId));
			$db->setQuery($query);
			$results = $db->loadResult();

				echo json_encode($results);
				jexit();
		}
	}
}
