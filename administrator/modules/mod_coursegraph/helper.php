<?php
defined('_JEXEC') or die;

/**
 * Helper for mod_coursegraph
 *
 * @since  1.6
 */
abstract class ModCoursegraphHelper
{
	public static function getData(&$params)
	{
		$db   = JFactory::getDBO();
		$query = $db->getQuery(true);
		$query->select('COUNT( * ) count, c.title AS course_title');
		$query->from(' #__tjlms_enrolled_users AS  eu');
		$query->join('LEFT', ' #__tjlms_courses c ON c.id = eu.course_id');
		$query->join('INNER', ' #__users u ON u.id = eu.user_id');
		$query->where('c.title IS NOT NULL ');
		$query->group('eu.course_id');
		$query->order('count desc');
		$count = (int)$params->get('count',10);
		$db->setQuery($query, 0, $count);
		$finalData = array();
		$result =  $db->loadAssocList();

		if(!empty($result))
		{
			foreach($result as $data)
			{
				$title = $data['course_title'];
				$finalData[] = array($title, (int)$data['count']);
			}
		}

		return $finalData;
	}
}
