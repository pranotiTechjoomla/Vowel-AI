<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  User.joomla
 * @copyright   Copyright (C) 2005 - 2020 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Http\Http;
use Joomla\CMS\User\User;
use Joomla\CMS\Http\Response;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
/**
 * Joomla User plugin
 *
 * @since  1.5
 */
class PlgUservowelusertrack extends JPlugin
{
	/**
	 * This method should handle any authentication and report back to the subject
	 *
	 * @param   array  $options  Array of extra options
	 *
	 * @return  void
	 *
	 * @since   1.5
	 */
	public function onUserAfterLogin($options)
	{
		if (!$this->app)
		{
			$this->app = Factory::getApplication();
		}

		// No need to track admin.
		if ($this->app->isClient('administrator'))
		{
			return;
		}

		$http               = new Http;
		$data               = new stdClass;
		$url                = trim($this->params->get('baseUrl'));
		$apiKey             = trim($this->params->get('apiKey'));
		$instance           = trim($this->params->get('instance'));
		$instance_url       = trim($this->params->get('instance_url'));
		$userData           = new User($options['user']->id);
		$data->name         = $userData->name;
		$data->email        = $userData->email;
		$data->instance     = $instance;
		$data->instance_url = $instance_url;
		$data->last_login   = JHtml::_('date', $userData->lastvisitDate, JText::_('DATE_FORMAT_LC4'));

		$headers = array(
			'Content-Type' => 'application/json',
			'x-api-key' => $apiKey);

		$result = $http->post($url, json_encode($data), $headers);
		$response = json_decode($result->body, true);
		$response['success'] = true;
	}
}
