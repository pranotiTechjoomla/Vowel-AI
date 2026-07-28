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

require_once JPATH_SITE . '/components/com_api/vendors/php-jwt/src/JWT.php';

use Firebase\JWT\JWT;
use Joomla\CMS\Factory;
use Joomla\CMS\User\UserHelper;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Filesystem\File;

use Joomla\CMS\Http\Http;

jimport('joomla.plugin.plugin');
jimport('joomla.html.html');
jimport('joomla.application.component.controller');
jimport('joomla.application.component.model');
jimport('joomla.user.helper');
jimport('joomla.user.user');
jimport('joomla.application.component.helper');

JModelLegacy::addIncludePath(JPATH_SITE . 'components/com_api/models');
require_once JPATH_SITE . '/components/com_api/libraries/authentication/user.php';
require_once JPATH_SITE . '/components/com_api/libraries/authentication/login.php';
require_once JPATH_ADMINISTRATOR . '/components/com_api/models/key.php';
require_once JPATH_ADMINISTRATOR . '/components/com_api/models/keys.php';

/**
 * Login API resource class
 *
 * @package  API
 * @since    1.6.0
 */
class UsersApiResourceLogin extends ApiResource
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
     * Post method
     *
     * @return  object
     */
    public function post()
    {
        $this->plugin->setResponse($this->keygen());
    }

    /**
     * Generate key method
     *
     * @return  object|boolean
     */
    public function keygen()
    {
        // Init variable
        $obj    = new stdclass;
        $umodel = new JUser;
        $user   = $umodel->getInstance();

        $app      = Factory::getApplication();
        $username = $app->input->get('username', 0, 'STRING');

        $user = Factory::getUser();
        $id   = UserHelper::getUserId($username);

        if ($id == null)
        {
            $model = FD::model('Users');
            $id    = $model->getUserId('email', $username);
        }
        
        // Check whether the user must reset their password.
		// Login is allowed to proceed so the mobile app receives a valid token,
		// but we flag it so the app can redirect to the reset flow immediately.
		// The session is cleared so the returned session cookie cannot trigger
		// Joomla's checkUserRequireReset() HTML redirect on the next API call.
		$requireReset = false;

		if (!empty($id))
		{
			$db = Factory::getDbo();
			$rQuery = $db->getQuery(true)
				->select($db->quoteName('requireReset'))
				->from($db->quoteName('#__users'))
				->where($db->quoteName('id') . ' = ' . (int) $id);
			$db->setQuery($rQuery);

			if ($db->loadResult())
			{
				$requireReset = true;
				Factory::getSession()->set('user', new User);
			}
		}

        $kmodel = new ApiModelKey;
        $model  = new ApiModelKeys;
        $key    = null;
        $newUser = false;

        // Get login user hash
        // $kmodel->setState('user_id', $user->id);

        // $kmodel->setState('user_id', $id);
        // $log_hash = $kmodel->getList();
        $model->setState('user_id', $id);
        $log_hash = $model->getItems();

        $log_hash = (!empty($log_hash)) ? $log_hash[count($log_hash) - count($log_hash)] : $log_hash;

        if (!empty($log_hash))
        {
            $key = $log_hash->hash;
            $newUser = false;
        }
        elseif ($key == null || empty($key))
        {
            // Create new key for user
            $data = array (
                'userid' => $user->id,
                'domain' => '' ,
                'state'  => 1,
                'id'     => '',
                'task'   => 'save',
                'c'      => 'key',
                'ret'    => 'index.php?option=com_api&view=keys',
                'option' => 'com_api',
                JSession::getFormToken() => 1
            );

            $result = $kmodel->save($data);

            // $key  = $result->hash;

            if (!$result)
            {
                return false;
            }

            // New User created
            $newUser = true;

            // Load api key table
            Table::addIncludePath(JPATH_ROOT . '/administrator/components/com_api/tables');
            $table = Table::getInstance('Key', 'ApiTable');
            $table->load(array('userid' => $user->id));
            $key = $table->hash;

            // Add new key in easysocial table
            $easyblog = JPATH_ROOT . '/administrator/components/com_easyblog/easyblog.php';

            if (File::exists($easyblog) && JComponentHelper::isEnabled('com_easysocial', true))
            {
                $this->updateEauth($user, $key);
            }
        }

        if (!empty($key))
        {
            $obj->auth = $key;
            $obj->code = '200';

            // $obj->id = $user->id;

            $obj->id = $id;

            // Generate claim for jwt
            $data = [
                "id" => trim($id),
                /*"iat" => '',
                "exp" => '',
                "aud" => '',
                "sub" => ''"*/
            ];

            // Using HS256 algo to generate JWT
            $jwt = JWT::encode($data, trim($key), 'HS256');

            if (isset($jwt) && $jwt != '')
            {
                $obj->jwt = $jwt;
            }
            else
            {
                $obj->jwt = false;
            }

            // New user created
            $obj->newUser = $newUser;
            $obj->requireResetPassword = $requireReset;

// Send data to Lambda function
$this->sendDataToLambda($user);
        $path = JPATH_SITE . '/components/com_tjlms/helpers/main.php';

		if (File::exists($path))
		{
			if (!class_exists('comtjlmsHelper'))
			{
				JLoader::register('comtjlmsHelper', $path);
				JLoader::load('comtjlmsHelper');
			}

			$comtjlmsHelperObj	= new comtjlmsHelper;
			$comtjlmsHelperObj->addActivity($user->id, 'APP_LOGIN');
		}
  
        }

        else
        {
            $obj->code = 403;
            $obj->message = JText::_('PLG_API_USERS_BAD_REQUEST_MESSAGE');
        }

        return ($obj);
    }

    /**
     * Method to update Easyblog auth keys
     *
     * @param   mixed  $user  User object
     * @param   mixed  $key   Key
     *
     * @return  integer
     *
     * @since   1.6
     */
    public function updateEauth ($user = null, $key = null)
    {
        require_once JPATH_ADMINISTRATOR . '/components/com_easysocial/includes/foundry.php';

        $model = FD::model('Users');
        $id    = $model->getUserId('username', $user->username);
        $user  = FD::user($id);
        $user->alias = $user->username;
        $user->auth  = $key;
        $user->store();

        return $id;
    }

    /**
     * Method to send user data to Lambda function
     *
     * @param   mixed  $user  User object
     *
     * @return  void
     *
     * @since   1.6
     */
    public function sendDataToLambda($user)
    {
        $http               = new Http;
        $data               = new stdClass;
        $url                = 'https://erj6gv5vtkineg5hh5k65vhzwe0zbopo.lambda-url.ap-south-1.on.aws/';
        // $apiKey             = 'wvtEvtlHMT3dEPV2XTL9Z628dNt4vvg75rtYAuT5';

        $data->email        = $user->email;
        $data->instance_name = 'Supriyatest';
        $data->platform     = 'mobile';

        $headers = array(
            'Content-Type' => 'application/json',
            // 'x-api-key' => $apiKey
        );

        $result = $http->post($url, json_encode($data), $headers);
		//print_r($result);die;

        $response = json_decode($result->body, true);
        //print_r($response);
        $response['success'] = true;
    }
}