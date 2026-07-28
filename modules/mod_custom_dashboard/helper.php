<?php
/**
 * @package     Joomla.Site
 * @subpackage  mod_articles_news
 *
 * @copyright   Copyright (C) 2005 - 2020 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

JLoader::register('ContentHelperRoute', JPATH_SITE . '/components/com_content/helpers/route.php');

JModelLegacy::addIncludePath(JPATH_SITE . '/components/com_content/models', 'ContentModel');
use Joomla\CMS\Factory;

/**
 * Helper for mod_articles_news
 *
 * @since  1.6
 */
abstract class ModcustomDashboard
{
	/**
	 * Get a list of the latest articles from the article model
	 *
	 * @param   \Joomla\Registry\Registry  &$params  object holding the models parameters
	 *
	 * @param  integer  $userId Optional field otherwise it will take from session user details
	 *
	 * @return  mixed
	 *
	 * @since 1.6
	 */
	public static function getEnrolledEvents(&$params, $userId = '')
	{
		if (empty($userId))
		{
			$user = Factory::getUser();
			$userId = $user->id;
		}
		$date             = date("Y-m-d");

		$db      = Factory::getDBO();

		$query = $db->getQuery(true);
		$query->select(array('e.*'));
		$query->from($db->qn('#__jticketing_events', 'e'));

		$query->join('LEFT', $db->qn('#__jticketing_venues', 'v') . ' ON (' . $db->qn('v.id') . ' = ' . $db->qn('e.venue') . ')');
		// $query->where($db->qn('e.parent_event') . ' = ' . $db->quote(0));

		$statusArray = array('A');

		if(!empty($userId))
		{
			$query->join('LEFT', $db->quoteName('#__jticketing_integration_xref', 'intxref')
			. ' ON (' . $db->qn('intxref.eventid') . ' = ' . $db->qn('e.id') . ')');

			$query->join('LEFT', $db->qn('#__jticketing_attendees', 'a') . ' ON (' . $db->qn('a.event_id') . ' = ' . $db->qn('intxref.id') . ')');


			$query->where($db->quoteName('a.status') . ' IN ("' . implode('","', $statusArray) . '")');
			$query->where($db->qn('a.owner_id') . ' = ' . $db->quote($userId));

		}

		$query->where($db->qn('e.startdate') . ' >= ' . $db->quote($date));
		$query->where($db->qn('e.state') . ' = ' . $db->quote('1'));


		$db->setQuery($query);
		$event = $db->loadObjectList();

		return count($event);
	}

	/**
	 * Get a list of the latest articles from the article model
	 *
	 * @param   \Joomla\Registry\Registry  &$params  object holding the models parameters
	 *
	 * @param  integer  $userId Optional field otherwise it will take from session user details
	 *
	 * @return  mixed
	 *
	 * @since 1.6
	 */
	public static function getCompletedEvents(&$params, $userId = '')
	{
		if (empty($userId))
		{
			$user = Factory::getUser();
			$userId = $user->id;
		}

		$db      = Factory::getDBO();

		$query = $db->getQuery(true);
		$query->select(array('e.*'));
		$query->from($db->qn('#__jticketing_events', 'e'));

		$query->join('LEFT', $db->qn('#__jticketing_venues', 'v') . ' ON (' . $db->qn('v.id') . ' = ' . $db->qn('e.venue') . ')');
		// $query->where($db->qn('e.parent_event') . ' = ' . $db->quote(0));

		$statusArray = array('A');

		if(!empty($userId))
		{
			$query->join('LEFT', $db->quoteName('#__jticketing_integration_xref', 'intxref')
			. ' ON (' . $db->qn('intxref.eventid') . ' = ' . $db->qn('e.id') . ')');

			$query->join('LEFT', $db->qn('#__jticketing_attendees', 'a') . ' ON (' . $db->qn('a.event_id') . ' = ' . $db->qn('intxref.id') . ')');

			$query->join('INNER', $db->qn('#__jticketing_checkindetails', 'c') . ' ON (' . $db->qn('c.attendee_id') . ' = ' . $db->qn('a.id') . ')');

			$query->where($db->quoteName('a.status') . ' IN ("' . implode('","', $statusArray) . '")');
			$query->where($db->qn('a.owner_id') . ' = ' . $db->quote($userId));
			$query->where($db->qn('c.checkin') . ' = ' . $db->quote('1'));
			$query->where("DATE(e.enddate) <= CURDATE()");

			// Filter by access levels for completed events
			$allowedViewLevels  = \JAccess::getAuthorisedViewLevels($userId);
			$implodedViewLevels = implode(',', $allowedViewLevels);
			$query->where($db->qn('e.access') . ' IN (' . $implodedViewLevels . ')');
		}

		$query->where($db->qn('e.state') . ' = ' . $db->quote('1'));

		$db->setQuery($query);
		$event = $db->loadObjectList();

		return count($event);
	}

	/**
	 * Get a list of the latest articles from the article model
	 *
	 * @param   \Joomla\Registry\Registry  &$params  object holding the models parameters
	 *
	 * @param  integer  $userId Optional field otherwise it will take from session user details
	 *
	 * @return  mixed
	 *
	 * @since 1.6
	 */
	public static function getOngoingEvents(&$params, $userId = '')
	{
		if (empty($userId))
		{
			$user = Factory::getUser();
			$userId = $user->id;
		}
		$date             = date("Y-m-d H:i:s");

		$db      = Factory::getDBO();

		$query = $db->getQuery(true);
		$query->select(array('e.*'));
		$query->from($db->qn('#__jticketing_events', 'e'));

		$query->join('LEFT', $db->qn('#__jticketing_venues', 'v') . ' ON (' . $db->qn('v.id') . ' = ' . $db->qn('e.venue') . ')');
		// $query->where($db->qn('e.parent_event') . ' = ' . $db->quote(0));

		$statusArray = array('A');

		if(!empty($userId))
		{
			$query->join('LEFT', $db->quoteName('#__jticketing_integration_xref', 'intxref')
			. ' ON (' . $db->qn('intxref.eventid') . ' = ' . $db->qn('e.id') . ')');

			$query->join('LEFT', $db->qn('#__jticketing_attendees', 'a') . ' ON (' . $db->qn('a.event_id') . ' = ' . $db->qn('intxref.id') . ')');


			$query->where($db->quoteName('a.status') . ' IN ("' . implode('","', $statusArray) . '")');
			$query->where($db->qn('a.owner_id') . ' = ' . $db->quote($userId));

		}
			$query->where("e.enddate >= UTC_TIMESTAMP()");
			$query->where("e.startdate <= UTC_TIMESTAMP()");
		$query->where($db->qn('e.state') . ' = ' . $db->quote('1'));


		$db->setQuery($query);
		$event = $db->loadObjectList();

		return count($event);
	}

	/**
	 * Get a list of the latest articles from the article model
	 *
	 * @param   \Joomla\Registry\Registry  &$params  object holding the models parameters
	 *
	 * @param  integer  $userId Optional field otherwise it will take from session user details
	 *
	 * @return  mixed
	 *
	 * @since 1.6
	 */
	public static function getUpComingEvents(&$params, $userId = '')
	{
		if (empty($userId))
		{
			$user = Factory::getUser();
			$userId = $user->id;
		}
		$date             = date("Y-m-d");

		$db      = Factory::getDBO();

		$query = $db->getQuery(true);
		$query->select(array('e.*'));
		$query->from($db->qn('#__jticketing_events', 'e'));

		$query->join('LEFT', $db->qn('#__jticketing_venues', 'v') . ' ON (' . $db->qn('v.id') . ' = ' . $db->qn('e.venue') . ')');
		// $query->where($db->qn('e.parent_event') . ' = ' . $db->quote(0));

		$statusArray = array('A');

		/*if(!empty($userId))
		{
			$query->join('LEFT', $db->quoteName('#__jticketing_integration_xref', 'intxref')
			. ' ON (' . $db->qn('intxref.eventid') . ' = ' . $db->qn('e.id') . ')');

			$query->join('LEFT', $db->qn('#__jticketing_attendees', 'a') . ' ON (' . $db->qn('a.event_id') . ' = ' . $db->qn('intxref.id') . ')');


			$query->where($db->quoteName('a.status') . ' IN ("' . implode('","', $statusArray) . '")');
			$query->where($db->qn('a.owner_id') . ' = ' . $db->quote($userId));

		}*/

		$query->where($db->qn('e.startdate') . ' > ' . $db->quote($date));
		$query->where($db->qn('e.state') . ' = ' . $db->quote('1'));


		$db->setQuery($query);
		$event = $db->loadObjectList();

		return count($event);
	}
}
