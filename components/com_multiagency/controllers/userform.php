<?php

/**
 * @version    CVS: 1.0.0
 * @package    Com_Multiagency
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2017 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */
// No direct access
defined('_JEXEC') or die;

require_once JPATH_COMPONENT . '/controller.php';

/**
 * User controller class.
 *
 * @since  1.6
 */
class MultiagencyControllerUserForm extends JControllerLegacy
{
	/**
	 * Method to check out an item for editing and redirect to the edit form.
	 *
	 * @return void
	 *
	 * @since    1.6
	 */
	public function edit()
	{
		$app = JFactory::getApplication();

		// Get the previous edit id (if any) and the current edit id.
		$previousId = (int) $app->getUserState('com_multiagency.edit.user.id');
		$editId     = $app->input->getInt('id', 0);

		// Set the user id for the user to edit in the session.
		$app->setUserState('com_multiagency.edit.user.id', $editId);

		// Get the model.
		$model = $this->getModel('UserForm', 'MultiagencyModel');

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

		$app->setUserState('com_multiagency.edit.user.data', null);

		// Redirect to the edit screen.
		$this->setRedirect(JRoute::_('index.php?option=com_multiagency&view=userform&layout=edit', false));
	}

	/**
	 * Method to save a user's profile data.
	 *
	 * @return void
	 *
	 * @throws Exception
	 * @since  1.6
	 */
	public function save()
	{
		// Check for request forgeries.
		JSession::checkToken() or jexit(JText::_('JINVALID_TOKEN'));

		// Initialise variables.
		$app   = JFactory::getApplication();
		$model = $this->getModel('UserForm', 'MultiagencyModel');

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
			$app->setUserState('com_multiagency.edit.user.data', $jform);

			$result = array();
			$result['success'] = false;
			$result['msg'] = JText::_("Invalid Data");

			echo json_encode($result);

			jexit();
		}

		// Attempt to save the data.
		$return = $model->save($data);

		// Check for errors.
		if ($return === false)
		{
			// Save the data in the session.
			$app->setUserState('com_multiagency.edit.user.data', $data);
			$itemId = $app->getMenu()->getActive()->id;
			$mainframe = JFactory::getApplication();
			$mainframe->redirect(JRoute::_('index.php?option=com_multiagency&view=userform&layout=edit&Itemid=' . $itemId, false));

			// Redirect back to the edit screen.
			$id = (int) $app->getUserState('com_multiagency.edit.user.id');
			$this->setMessage(JText::sprintf('Save failed', $model->getError()), 'warning');
			$this->setRedirect(JRoute::_('index.php?option=com_multiagency&view=userform&layout=edit&id=' . $id, false));
		}

		// Check in the profile.
		if ($return)
		{
			$model->checkin($return);
		}

		// Clear the profile id from the session.
		$app->setUserState('com_multiagency.edit.user.id', null);

		// Redirect user to list view
		$this->setRedirect(JRoute::_('index.php?option=com_multiagency&view=users', false));

		// Flush the data from the session.
		$app->setUserState('com_multiagency.edit.user.data', null);
	}

	/**
	 * Method to abort current operation
	 *
	 * @return void
	 *
	 * @throws Exception
	 */
	public function cancel()
	{
		$app = JFactory::getApplication();

		// Get the current edit id.
		$editId = (int) $app->getUserState('com_multiagency.edit.user.id');

		// Get the model.
		$model = $this->getModel('UserForm', 'MultiagencyModel');

		// Check in the item
		if ($editId)
		{
			$model->checkin($editId);
		}

		$menu = JFactory::getApplication()->getMenu();
		$item = $menu->getActive();
		$url  = (empty($item->link) ? 'index.php?option=com_multiagency&view=users' : $item->link);
		$this->setRedirect(JRoute::_($url, false));
	}

	/**
	 * Method to check out an email is already exist or not.
	 *
	 * @return void
	 *
	 * @since    1.6
	 */
	public function validateEmail()
	{
		$app = JFactory::getApplication();
		$emailId	= $app->input->get('email', '', 'STRING');

		// Get the model.
		$model = $this->getModel('UserForm', 'MultiagencyModel');

		if ( $model->validateEmail($emailId))
		{
			// If already present
			echo "failure";
			exit();
		}
		else
		{
			// New email id found
			echo "success";
			exit();
		}

		exit;
	}

	/**
	 * Method to check out an username is already exist or not.
	 *
	 * @return void
	 *
	 * @since    1.6
	 */
	public function validateUserName()
	{
		$app		= JFactory::getApplication();
		$userName	= $app->input->get('username', '', 'STRING');

		// Get the model.
		$model = $this->getModel('UserForm', 'MultiagencyModel');

		if ( $model->validateUserName($userName))
		{
			// If already present
			echo "failure";
			exit();
		}
		else
		{
			// New user name found
			echo "success";
			exit();
		}

		exit;
	}
}
