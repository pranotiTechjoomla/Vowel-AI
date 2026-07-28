<?php
/**
 * @package     API
 * @subpackage  plg_api_users
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2019 Techjoomla, Tekdi Technologies Pvt. Ltd. All rights reserved.
 * @license     GNU GPLv2 <http://www.gnu.org/licenses/old-licenses/gpl-2.0.html>
 */

// No direct access.
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\Component\Actionlogs\Administrator\Model\ActionlogModel;

jimport('joomla.plugin.plugin');

/**
 * Logout API resource class
 *
 * @package  API
 * @since    1.6.0
 */
class UsersApiResourceLogout extends ApiResource
{
    /**
     * Get method
     *
     * @return  object
     */
    public function get()
    {
        $this->plugin->setResponse(JText::_('PLG_API_USERS_GET_METHOD_NOT_ALLOWED_MESSAGE'));
    }

    /**
     * Post method - Handle logout
     *
     * @return  object
     */
    public function post()
    {
        $this->plugin->setResponse($this->logout());
    }

    /**
     * Logout method
     *
     * @return  object|boolean
     */
    public function logout()
    {
        $obj = new stdclass;
        $app = Factory::getApplication();
        $user = Factory::getUser();

        if ($user->id) {
            // Get user ID before logout
            $userId = $user->id;
            $username = $user->username;

            // Clean up all sessions for this user from database
            $this->cleanupUserSessions($userId);

            // Log the logout action
            $this->addLogoutLog($userId, $username);

            // Perform logout
            $app->logout($userId);

            $obj->success = true;
            $obj->message = Text::_('PLG_API_USERS_LOGOUT_SUCCESS_MESSAGE');
            $obj->code = '200';
        } else {
            $obj->success = false;
            $obj->message = Text::_('PLG_API_USERS_NOT_LOGGED_IN_MESSAGE');
            $obj->code = '400';
        }

        return $obj;
    }

    /**
     * Clean up all sessions for a specific user
     *
     * @param   int  $userId  User ID
     *
     * @return  void
     */
    private function cleanupUserSessions($userId)
    {
        try {
            $db = Factory::getDbo();
            $query = $db->getQuery(true)
                ->delete($db->quoteName('#__session'))
                ->where($db->quoteName('userid') . ' = ' . (int) $userId);
            
            $db->setQuery($query);
            $db->execute();
        } catch (Exception $e) {
            // Log error but don't fail the logout
            error_log('Session cleanup error: ' . $e->getMessage());
        }
    }

    /**
     * Add logout action to action logs
     *
     * @param   int     $userId    User ID
     * @param   string  $username  Username
     *
     * @return  void
     */
    private function addLogoutLog($userId, $username)
    {
        try {
            $context = 'com_users';
            $messageLanguageKey = 'PLG_ACTIONLOG_JOOMLA_USER_LOGGED_OUT_MOBILE';

            $message = [
                'action'      => 'LOGOUT',
                'userid'      => $userId,
                'username'    => $username,
                'accountlink' => 'index.php?option=com_users&task=user.edit&id=' . $userId,
                'app'         => 'PLG_ACTIONLOG_JOOMLA_APPLICATION_' . Factory::getApplication()->getName(),
            ];

            $this->addLog(array($message), $messageLanguageKey, $context, $userId);
        } catch (Exception $e) {
            // Log error but don't fail the logout
            error_log('Logout logging error: ' . $e->getMessage());
        }
    }

    /**
     * Proxy for ActionlogsModelUserlog addLog method
     *
     * This method adds a record to #__action_logs contains (message_language_key, message, date, context, user)
     *
     * @param   array   $messages            The contents of the messages to be logged
     * @param   string  $messageLanguageKey  The language key of the message
     * @param   string  $context             The context of the content passed to the plugin
     * @param   int     $userId              ID of user perform the action, usually ID of current logged in user
     *
     * @return  void
     *
     * @since   1.0.3
     */
    protected function addLog($messages, $messageLanguageKey, $context, $userId = null)
    {
        $app = Factory::getApplication();
        
        if (class_exists('Joomla\Component\Actionlogs\Administrator\Model\ActionlogModel')) {
            $model = new ActionlogModel();
            $model->addLog($messages, $messageLanguageKey, $context, $userId);
        }
    }
}

