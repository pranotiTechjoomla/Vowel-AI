<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  mod_licensedusers
 *
 * @copyright   Copyright (C) 2005 - 2016 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

// Include the syndicate functions only once
require_once __DIR__ . '/helper.php';

// GETTING MODULE PARAMS
$prodLimit    = $params->get('limit', '5');
$module_mode  = $params->get('module_mode');
$module_count = ModtjdashboardHelper::getmodulecount();
$module_count = ($module_count != 1) ? $module_count : '';

if (!empty($module_mode))
{
	switch ($module_mode)
	{
		case 'tjcourse';
			$result = array();
			ModtjdashboardHelper::getCoursecompletecount($result, $prodLimit);

			if (count($result) < $prodLimit)
			{
				$remaining = $prodLimit - count($result);
				ModtjdashboardHelper::getPopularcourses($result, $remaining);
			}

			$heading = JText::_('MOD_TJDASHBOARD_UPCOMING_CLASSROOM_TRAINING');
			break;

		case 'tjevents';
			$result = array();
			ModtjdashboardHelper::getEventcompletecount($result, $prodLimit);

			if (count($result) < $prodLimit)
			{
				$remaining = $prodLimit - count($result);
				ModtjdashboardHelper::getPopularevent($result, $prodLimit);
			}

			$heading = JText::_('MOD_TJDASHBOARD_RECENT_POPULAR_EVENTS');
			break;
	}
}

require JModuleHelper::getLayoutPath('mod_tjdashboard', $params->get('layout', 'course'));
