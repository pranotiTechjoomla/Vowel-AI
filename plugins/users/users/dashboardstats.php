<?php
/**
 * @package     Com.Api
 * @subpackage  users
 * @copyright   Copyright (C) 2009-2023 Techjoomla, Techjoomla Pvt. Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access.
defined('_JEXEC') or die();

use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Factory;
use Joomla\Registry\Registry;
use Joomla\CMS\Language\Text;

/**
 * User Api.
 * Returns the user stats about training & courses
 *
 * @package  Com.Api
 *
 * @since    2.0
 */
class UsersApiResourceDashboardstats extends ApiResource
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
	 * Function to get the user stats about training & courses
	 *
	 * @return object|void User training & courses stats on success. raise error on failure.
	 *
	 * @since   2.0
	 */

	public function get()
	{
		$result = new stdClass;
		$stats = array();
		$input  = Factory::getApplication()->input;
		$userid = Factory::getUser()->id;

		if (!empty($userid))
		{
			// Code to get training stats
			$module = ModuleHelper::getModule('mod_custom_dashboard');
			$moduleParams = new Registry($module->params);

			JLoader::register('ModcustomDashboard', JPATH_SITE . '/modules/mod_custom_dashboard/helper.php');
			$enrolledTrainingCount = ModcustomDashboard::getEnrolledEvents($moduleParams, $userid);
			$completedTrainingCount = ModcustomDashboard::getCompletedEvents($moduleParams, $userid);
			$onlineTrainingCount = ModcustomDashboard::getOngoingEvents($moduleParams, $userid);
			$upComingTrainingCount = ModcustomDashboard::getUpComingEvents($moduleParams, $userid);

			$stats['training']['enrolledTrainingCount'] = $enrolledTrainingCount;
			$stats['training']['completedTrainingCount'] = $completedTrainingCount;
			$stats['training']['onlineTrainingCount'] = $onlineTrainingCount;
			$stats['training']['upComingTrainingCount'] = $upComingTrainingCount;

			// Code to get course stats
			JLoader::register('TjlmsModelCourses', JPATH_SITE . '/components/com_tjlms/models/courses.php');
			$tjlmsCoursesModel  = BaseDatabaseModel::getInstance('Courses', 'TjlmsModel', array('ignore_request' => true));
			$tjlmsCoursesModel->filter_user = $userid;
			$menuParams                = new Registry;
			$tjlmsCoursesModel->setState('params', $menuParams);
			$tjlmsCoursesModel->setState('com_tjlms.filter.user_id', $userid);
			$tjlmsCoursesModel->setState('com_tjlms.filter.course_status', 'incompletedcourses');
			$tjlmsCoursesModel->courses_to_show = 'enrolled';
			$enrolledCourses  = $tjlmsCoursesModel->getItems();
			$enrolledCoursesCount  = count($enrolledCourses);

			$coursesModel  = BaseDatabaseModel::getInstance('Courses', 'TjlmsModel', array('ignore_request' => true));
			$coursesModel->setState('params', $menuParams);
			$coursesModel->filter_user = $userid;
			$coursesModel->setState('com_tjlms.filter.user_id', $userid);
			$coursesModel->courses_to_show = 'completed';
			$completedCourses = $coursesModel->getItems();
			$completedCoursesCount  = count($completedCourses);

			$totalcoursesModel  = BaseDatabaseModel::getInstance('Courses', 'TjlmsModel', array('ignore_request' => true));
			$totalcoursesModel->setState('params', $menuParams);
			$totalCourses = $totalcoursesModel->getItems();
			$totalCoursesCount  = count($totalCourses);

			$stats['courses']['enrolledCoursesCount'] = $enrolledCoursesCount;
			$stats['courses']['completedCoursesCount'] = $completedCoursesCount;
			$stats['courses']['totalCoursesCount'] = $totalCoursesCount;
		}
		else
		{
			ApiError::raiseError(400, Text::_('PLG_API_USERS_USER_NOT_FOUND_MESSAGE'));

			return;
		}

		// Return result
		$result->result = $stats;
		$this->plugin->setResponse($result);

		return;
	}
}
