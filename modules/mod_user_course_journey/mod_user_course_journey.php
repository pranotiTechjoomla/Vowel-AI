<?php
defined('_JEXEC') or die;

use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\Factory;

require_once __DIR__ . '/helper.php';

// Get user ID from module parameters
$user_id = Factory::getUser()->id;

// Fetch the user's assigned courses and journey data
$courses = ModUserCourseJourneyHelper::getUserCourses($user_id);

if(empty($courses))
{
    return false;
}

// Load the template with the fetched data
require ModuleHelper::getLayoutPath('mod_user_course_journey', 'default');
