<?php
/**
 * @package API plugins
 * @copyright Copyright (C) 2009 2014 Techjoomla, Tekdi Technologies Pvt. Ltd. All rights reserved.
 * @license GNU GPLv2 <http://www.gnu.org/licenses/old-licenses/gpl-2.0.html>
 * @link http://www.techjoomla.com
*/

defined('_JEXEC') or die( 'Restricted access' );

jimport('joomla.plugin.plugin');

use Joomla\CMS\Factory;

class plgAPIUsers extends ApiPlugin
{
	public function __construct(&$subject, $config = array())
	{
		parent::__construct($subject, $config = array());

		ApiResource::addIncludePath(dirname(__FILE__).'/users');

		/*load language file for plugin frontend*/
		$lang = Factory::getLanguage();
		$lang->load('plg_api_users', JPATH_ADMINISTRATOR,'',true);

		// Set the login resource to be public
		$this->setResourceAccess('login', 'public','get');
		$this->setResourceAccess('logout', 'public', 'post');
		$this->setResourceAccess('users', 'public', 'post');
		$this->setResourceAccess('config', 'public', 'get');
		$this->setResourceAccess('user', 'public', 'post');
		$this->setResourceAccess('userinfo', 'public', 'post');
		$this->setResourceAccess('userinfo', 'public', 'get');
		$this->setResourceAccess('dashboardstats', 'public', 'get');
		$this->setResourceAccess('dashboardcourses', 'public', 'get');
		$this->setResourceAccess('dashboardtrainings', 'public', 'get');
		$this->setResourceAccess('dashboardcertificates', 'public', 'get');
		$this->setResourceAccess('usercertificate', 'public', 'get');
		$this->setResourceAccess('profilepicture', 'public', 'post');
		$this->setResourceAccess('forgotpassword', 'public', 'post');
		$this->setResourceAccess('forgotusername', 'public', 'post');
	}
}
