<?php
/**
 * @package     Com.Api
 * @subpackage  users
 * @copyright   Copyright (C) 2009-2023 Techjoomla, Techjoomla Pvt. Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access.
defined('_JEXEC') or die();

use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ModuleHelper;

/**
 * User Api.
 * Returns the user trainings (All|Upcoming|Past|Ongoing|Completed|UpcomingOngoing|TodaysEvents)
 *
 * @package  Com.Api
 *
 * @since    2.0
 */
class UsersApiResourceDashboardtrainings extends ApiResource
{
	/**
	 * Function post
	 *
	 * @return void
	 */
	public function post()
	{
		$this->plugin->setResponse("Use GET method");

		return;
	}

	/**
	 * Function to get the user trainings (All|Upcoming|Past|Ongoing|Completed|UpcomingOngoing|TodaysEvents)
	 *
	 * @return object|void User trainings on success. raise error on failure.
	 *
	 * @since   2.0
	 */

	public function get()
	{
		$result = new stdClass;
		$input  = Factory::getApplication()->input;
		$userid = Factory::getUser()->id;
		$module_mode = $input->get('time_specification', '', 'STRING');
		$defaultCatid = $input->get('defaultCatid', '50', 'INTEGER');

		// Code to get training stats
		$module = ModuleHelper::getModule('mod_jticketing_event');

		$params = new JRegistry($module->params);

		$params->set('show_time', $module_mode);
		$params->set('defaultCatid', $defaultCatid);

		JLoader::register('ModJTicketingHelper', JPATH_SITE . '/modules/mod_jticketing_event/helper.php');
		$trainingList = ModJTicketingHelper::getData($params, $userid);

		// Return result
		$result->result = $trainingList;
		$this->plugin->setResponse($result);

		return;
	}
}
