<?php
/**
 * @package     IESA
 * @subpackage  mod_custom_psyplans
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2021 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access
defined('_JEXEC') or die;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Factory;
use Joomla\Registry\Registry;

// Include the news functions only once
JLoader::register('ModcustomDashboard', __DIR__ . '/helper.php');
JLoader::register('TjlmsModelCourses', JPATH_SITE . '/components/com_tjlms/models/courses.php');

$enrolledTrainingCount = ModcustomDashboard::getEnrolledEvents($params);
$completedTrainingCount = ModcustomDashboard::getCompletedEvents($params);
$onlineTrainingCount = ModcustomDashboard::getOngoingEvents($params);
$upComingTrainingCount = ModcustomDashboard::getUpComingEvents($params);

	$tjlmsCoursesModel  = BaseDatabaseModel::getInstance('Courses', 'TjlmsModel', array('ignore_request' => true));
	$tjlmsCoursesModel->filter_user = Factory::getUser()->id;
	$menuParams                = new Registry;
	$tjlmsCoursesModel->setState('params', $menuParams);
	$tjlmsCoursesModel->setState('com_tjlms.filter.course_status', 'incompletedcourses');
	$tjlmsCoursesModel->courses_to_show = 'enrolled';
	$enrolledCourses  = $tjlmsCoursesModel->getItems();
	$enrolledCoursesCount  = count($enrolledCourses);

	$coursesModel  = BaseDatabaseModel::getInstance('Courses', 'TjlmsModel', array('ignore_request' => true));
	$coursesModel->setState('params', $menuParams);
	$coursesModel->filter_user = Factory::getUser()->id;
	$coursesModel->courses_to_show = 'completed';
	$completedCourses = $coursesModel->getItems();
	$completedCoursesCount  = count($completedCourses);

	$totalcoursesModel  = BaseDatabaseModel::getInstance('Courses', 'TjlmsModel', array('ignore_request' => true));
	$totalcoursesModel->setState('params', $menuParams);
	$totalCourses = $totalcoursesModel->getItems();
	$totalCoursesCount  = count($totalCourses);

require ModuleHelper::getLayoutPath('mod_custom_dashboard', $params->get('layout', 'default'));
