<?php
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\CMS\User\UserHelper;
use Joomla\CMS\Language\Text;

class UsersApiResourceForgotpassword extends ApiResource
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

    /**
     * Post method
     *
     * @return  object
     */
	public function post()
	{
		$input  = Factory::getApplication()->input;
		$action = $input->getString('action');

		// Common: Load model & form path
		JForm::addFormPath(JPATH_SITE . '/components/com_users/models/forms');
		JModelLegacy::addIncludePath(JPATH_SITE . '/components/com_users/models', 'UsersModel');
		$model = JModelLegacy::getInstance('Reset', 'UsersModel');

		switch ($action) {
			case 'reset':
				$this->handleReset($input, $model);
				break;

			case 'confirm':
				$this->handleConfirm($input, $model);
				break;

			case 'complete':
				$this->handleComplete($input, $model);
				break;

			default:
				$this->plugin->setResponse([
					'code' => 400,
					'message' => 'Invalid action provided.'
				]);
		}
	}

    /**
     * Handle reset action
     *
     * @param   JInput  $input  Input object
     * @param   object  $model  Model object
     *
     * @return  void
     */
	private function handleReset($input, $model)
	{
		$email = $input->getString('email');

		if (empty($email)) {
			$this->plugin->setResponse([
				'code' => 400,
				'message' => Text::_('COM_USERS_EMAIL_PASSWORD_RESET_CONFIRM_EMAIL_REQUIRED')
			]);
			return;
		}

		$userId = $this->getUserIdByEmail($email);

		if (!$userId) {
			$this->plugin->setResponse([
				'code' => 404,
				'message' => Text::_('COM_USERS_EMAIL_PASSWORD_RESET_CONFIRM_EMAIL_NOT_FOUND')
			]);
			return;
		}

		try {
			$user = Factory::getUser($userId);
			$result = $model->processResetRequest(['email' => $user->email, 'requestMode' => 'mobileApi']);

			if ($result === true) {
				$this->plugin->setResponse([
					'code' => 200,
					'message' => Text::_('COM_USERS_EMAIL_PASSWORD_RESET_EMAIL_SEND_SUCCESS')
				]);
			} else {
				throw new Exception();
			}
		} catch (Exception $e) {
			$this->plugin->setResponse([
				'code' => 500,
				'message' => Text::_('COM_USERS_EMAIL_PASSWORD_RESET_EMAIL_SEND_FAILD')
			]);
		}
	}

    /**
     * Handle confirm and complete actions
     *
     * @param   JInput  $input  Input object
     * @param   object  $model  Model object
     *
     * @return  void
     */
	private function handleConfirm($input, $model)
	{
		$username = $input->getString('username');
		$token    = $input->getString('token');

		if (empty($username) || empty($token)) {
			$this->plugin->setResponse([
				'code' => 400,
				'message' => Text::_('COM_USERS_EMAIL_PASSWORD_RESET_COMPLETE_TOKEN_AND_USERNAME_REQUIRED')
			]);
			return;
		}

		$result = $model->processResetConfirm([
			'username' => $username,
			'token' => $token
		]);

		$this->plugin->setResponse([
			'code' => $result === true ? 200 : 500,
			'message' => $result === true ?
				Text::_('COM_USERS_EMAIL_PASSWORD_RESET_CONFIRM_SUCCESS') :
				Text::_('COM_USERS_EMAIL_PASSWORD_RESET_CONFIRM_FAILD')
		]);
	}

    /**
     * Handle complete action
     *
     * @param   JInput  $input  Input object
     * @param   object  $model  Model object
     *
     * @return  void
     */
	private function handleComplete($input, $model)
	{
		$password1 = $input->getString('password1');
		$password2 = $input->getString('password2');

		if (empty($password1) || empty($password2) || $password1 !== $password2) {
			$this->plugin->setResponse([
				'code' => 400,
				'message' => Text::_('COM_USERS_EMAIL_PASSWORD_RESET_COMPLETE_PASSWORD_REQUIRED')
			]);
			return;
		}

		$result = $model->processResetComplete([
			'password1' => $password1,
			'password2' => $password2
		]);

		$this->plugin->setResponse([
			'code' => $result === true ? 200 : 500,
			'message' => $result === true ?
				Text::_('COM_USERS_EMAIL_PASSWORD_RESET_COMPLETE_SUCCESS') :
				Text::_('COM_USERS_EMAIL_PASSWORD_RESET_COMPLETE_FAILD')
		]);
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
