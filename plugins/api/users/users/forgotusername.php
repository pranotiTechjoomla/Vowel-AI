<?php
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\CMS\User\UserHelper;

class UsersApiResourceForgotusername extends ApiResource
{
	/**
	 * Get method
	 *
	 * @return  object
	 */
	public function get()
	{
		$this->plugin->setResponse(Text::_('PLG_API_USERS_GET_METHOD_NOT_ALLOWED_MESSAGE'));
	}

	public function post()
	{
		$app = Factory::getApplication();
		$input = $app->input;

        $email = $input->getString('email');

        if (empty($email)) {
            $this->plugin->setResponse([
                'code' => 400,
                'message' => JText::_('COM_USERS_EMAIL_PASSWORD_REMIND_USERNAME_EMAIL_REQUIRED')
            ]);
            return;
        }

        // Get user ID by email
        $userId = $this->getUserIdByEmail($email);

        if (!$userId) {
            $this->plugin->setResponse([
                'code' => 404,
                'message' => JText::_('COM_USERS_EMAIL_PASSWORD_REMIND_USERNAME_EMAIL_NOT_FOUND')
            ]);
            return;
        }

        $user = Factory::getUser($userId);

        // Ensure the reset form is registered
        JForm::addFormPath(JPATH_SITE . '/components/com_users/models/forms');

        // Load com_users model
        JModelLegacy::addIncludePath(JPATH_SITE . '/components/com_users/models', 'UsersModel');
        $model = JModelLegacy::getInstance('Remind', 'UsersModel');

        // Process request using Joomla core logic
        $return = $model->processRemindRequest(['email' => $user->email, 'requestMode' => 'mobileApi']);

        // Send Joomla reset password email
        if ($return === true) {
            $this->plugin->setResponse([
                'code' => 200,
                'message' => JText::_('COM_USERS_EMAIL_PASSWORD_REMIND_USERNAME_SUCCESS')
            ]);
        } else {
            $this->plugin->setResponse([
                'code' => 500,
                'message' => JText::_('COM_USERS_EMAIL_PASSWORD_REMIND_USERNAME_FAILD')
            ]);
        }
	}

    /**
     * Get Joomla user ID by email (case-sensitive).
     *
     * @param   string  $email  User's email address
     *
     * @return  mixed   User ID if found, or false
     */
    public function getUserIdByEmail($email)
    {
        $db = \Joomla\CMS\Factory::getDbo();
        $query = $db->getQuery(true)
            ->select($db->quoteName('id'))
            ->from($db->quoteName('#__users'))
            ->where($db->quoteName('email') . ' = ' . $db->quote(trim($email)));
        
        $db->setQuery($query);

        return $db->loadResult() ?: false;
    }
}