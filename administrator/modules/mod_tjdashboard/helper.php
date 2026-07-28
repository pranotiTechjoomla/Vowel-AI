<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  mod_licensedusers
 *
 * @copyright   Copyright (C) 2005 - 2016 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

/**
 * Helper for mod_licensedusers
 *
 * @since  1.5
 */
abstract class ModtjdashboardHelper
{
	/**
	 * This function return array of js files which is loaded from tjassesloader plugin.
	 *
	 * @param   array  &$result  Result.
	 * @param   int    $limit    No of results to be fetched
	 *
	 * @return   void
	 *
	 * @since  1.0.0
	 */
	public static function getPopularcourses(&$result, $limit)
	{
		$db = JFactory::getDbo();
		$query = $db->getQuery(true);
		$query->select('c.id, c.title, COUNT(e.course_id) as value_occurrence');
		$query->from($db->quoteName('#__tjlms_courses') . ' as c');
		$query->where($db->quoteName('c.state') . " = " . $db->quote('1'));

		if (!empty($result))
		{
			$completedKeys = array_keys($result);
			$query->where($db->quoteName('c.id') . " NOT IN(" . implode(',', $completedKeys) . ")");
		}

		$query->join('INNER', $db->quoteName('#__tjlms_enrolled_users') . ' as e ON e.course_id=c.id');
		$query->order(('COUNT(e.course_id)') . ' DESC');
		$query->setLimit($limit);

		$db->setQuery($query);
		$enrolled_data = $db->loadAssoclist('id');

		foreach ($enrolled_data as $cid => $course)
		{
			$query = $db->getQuery(true);
			$query->select('COUNT(c.course_id) as complete_count');
			$query->from($db->quoteName('#__tjlms_course_track') . ' as c');
			$query->join('INNER', $db->quoteName('#__tjlms_enrolled_users') . ' as eu ON c.course_id=eu.course_id');
			$query->where($db->quoteName('c.status') . " = 'C'");
			$query->where($db->quoteName('c.user_id') . " = " . $db->quoteName('eu.user_id'));
			$query->where($db->quoteName('c.course_id') . " = " . (int) $cid);
			$db->setQuery($query);
			$result[$cid]['complete_count'] = $db->loadResult();
		}
	}

	/**
	 * This function return array of js files which is loaded from tjassesloader plugin.
	 *
	 * @param   array  &$result  Result.
	 * @param   int    $limit    No of results to be fetched
	 *
	 * @return   void
	 *
	 * @since  1.0.0
	 */
	public static function getCoursecompletecount(&$result, $limit)
	{
		$db = JFactory::getDbo();
		$query = $db->getQuery(true);
		$query->select('c.course_id, course.title, COUNT(c.course_id) as complete_count');
		$query->from($db->quoteName('#__tjlms_course_track') . ' as c');
		$query->join('INNER', $db->quoteName('#__tjlms_courses') . ' as course ON c.course_id=course.id');
		$query->join('INNER', $db->quoteName('#__tjlms_enrolled_users') . ' as eu ON c.course_id=eu.course_id');
		$query->where($db->quoteName('c.status') . " = 'C'");
		$query->where($db->quoteName('c.user_id') . " = " . $db->quoteName('eu.user_id'));
		$query->group($db->quoteName('c.course_id'));
		$query->order(('COUNT(c.course_id)') . ' DESC');
		$query->setLimit($limit);
		$db->setQuery($query);
		$result = $db->loadAssoclist('course_id');

		foreach ($result as $cid => $course)
		{
			$query = $db->getQuery(true);
			$query->select('COUNT(c.course_id) as value_occurrence');
			$query->from($db->quoteName('#__tjlms_enrolled_users') . ' as c');
			$query->where($db->quoteName('c.course_id') . " = " . (int) $cid);
			$db->setQuery($query);
			$result[$cid]['value_occurrence'] = $db->loadResult();
		}
	}

	/**
	 * This function return array of js files which is loaded from tjassesloader plugin.
	 *
	 * @param   array  &$result  Result.
	 * @param   int    $limit    No of results to be fetched
	 *
	 * @return   void
	 *
	 * @since  1.0.0
	 */
	public static function getPopularevent(&$result, $limit)
	{
		$db = JFactory::getDbo();
		$query = $db->getQuery(true);
		$query->select('e.id,e.title, COUNT(a.event_id) as value_occurrence');
		$query->from($db->quoteName('#__jticketing_attendees') . ' as a');
		$query->where($db->quoteName('e.state') . " = " . $db->quote('1'));
		$query->join('INNER', $db->quoteName('#__jticketing_events') . ' as e ON e.id=a.event_id');
		$query->order(('COUNT(a.event_id)') . ' DESC');
		$query->setLimit($limit);

		if (!empty($result))
		{
			$completedKeys = array_keys($result);
			$query->where($db->quoteName('e.id') . " NOT IN( " . implode(',', $completedKeys) . ")");
		}

		$db->setQuery($query);
		$enrolled_data = $db->loadAssoclist('id');

		foreach ($enrolled_data as $cid => $course)
		{
			$query = $db->getQuery(true);
			$query->select('COUNT(c.eventid) as complete_count');
			$query->from($db->quoteName('#__jticketing_checkindetails') . ' as c');
			$query->where($db->quoteName('c.checkin') . " = '1'");
			$query->where($db->quoteName('c.eventid') . " = " . (int) $cid);
			$db->setQuery($query);
			$result[$cid]['complete_count'] = $db->loadResult();
		}
	}

	/**
	 * This function return array of js files which is loaded from tjassesloader plugin.
	 *
	 * @param   array  &$result  Result.
	 * @param   int    $limit    No of results to be fetched
	 *
	 * @return   void
	 *
	 * @since  1.0.0
	 */
	public static function getEventcompletecount(&$result, $limit)
	{
		$db = JFactory::getDbo();
		$query = $db->getQuery(true);
		$query->select('e.id,e.title, c.eventid as course_id, COUNT(c.eventid) as complete_count');
		$query->from($db->quoteName('#__jticketing_checkindetails') . ' as c');
		$query->join('INNER', $db->quoteName('#__jticketing_events') . ' as e ON e.id=c.eventid');

		$query->where($db->quoteName('c.checkin') . " = '1'");
		$query->group($db->quoteName('c.eventid'));
		$query->order(('COUNT(c.eventid)') . ' DESC');
		$query->setLimit($limit);
		$db->setQuery($query);
		$result = $db->loadAssoclist('course_id');

		foreach ($result as $cid => $event)
		{
			$query = $db->getQuery(true);
			$query->select('COUNT(a.event_id) as value_occurrence');
			$query->from($db->quoteName('#__jticketing_attendees') . ' as a');
			$query->where($db->quoteName('a.event_id') . " = " . (int) $cid);
			$db->setQuery($query);
			$result[$cid]['value_occurrence'] = $db->loadResult();
		}
	}

	/**
	 * This function getmodulecount
	 *
	 * @return   INT
	 *
	 * @since  1.0.0
	 */
	public static function getmodulecount()
	{
		static $module_count = 0;
		$module_count++;

		return $module_count;
	}
}
