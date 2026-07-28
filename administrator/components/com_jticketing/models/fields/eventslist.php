<?php
/**
 * @package     JTicketing
 * @subpackage  com_jticketing
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2021 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access.
defined('_JEXEC') or die();

jimport('joomla.form.helper');
JFormHelper::loadFieldClass('list');
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;


/**
 * Supports an HTML select list of courses
 *
 * @since  2.1.0
 */
class JFormFieldEventsList extends JFormFieldList
{
	/**
	 * The form field type.
	 *
	 * @var   string
	 * @since 2.1
	 */
	protected $type = 'eventslist';

	/**
	 * Method to get a list of options for a list input.
	 *
	 * @return array An array of JHtml options.
	 *
	 * @since   2.1
	 */
	protected function getOptions($addSelectOption = true)
	{
		//echo date("Y-m-d H:i:s", time() ) . " 1.0 <br/>";
		$user     = Factory::getUser();
		$db       = Factory::getDbo();
		$options  = [];
		
		// Get component params if you need the start date config
		$comParams = JT::config();
		
		// Permissions
		$superUser    = $user->authorise('core.admin');
		$canEnrollAll = $user->authorise('core.enrollall', 'com_jticketing');
		$canEnrollOwn = $user->authorise('core.enrollown', 'com_jticketing');
		
		// Prepare query
		$query = $db->getQuery(true)
			->select([
				$db->quoteName('i.id', 'xref_id'),
				$db->quoteName('e.title'),
				$db->quoteName('e.startdate'),
				$db->quoteName('e.id','eventid')
			])
			->from($db->quoteName('#__jticketing_events', 'e'))
			->join('LEFT', $db->quoteName('#__jticketing_integration_xref', 'i') . ' ON (' . $db->quoteName('i.eventid') . ' = ' . $db->quoteName('e.id') . ')')
			// ->where($db->quoteName('e.state') . ' = 1')
			->where($db->quoteName('i.source') . ' = ' . $db->quote('com_jticketing'));
		
		// Apply filtering for non-super users
		if (!$superUser)
		{
			if ($canEnrollAll)
			{
				// No additional filter
			}
			elseif ($canEnrollOwn)
			{
				$query->where($db->quoteName('created_by') . ' = ' . (int) $user->id);
			}
			else
			{
				// No permission — return empty list
				return $options;
			}
		}
		
		// Order by title
		$query->order($db->quoteName('eventid') . ' ASC');
		
		$db->setQuery($query);
		$eventList = $db->loadObjectList();
		
		  // Add 'Select Event' option only if needed
		if ($addSelectOption)
		{
			$options[] = HTMLHelper::_('select.option', '', Text::_('SELONE_EVENT'));
		}
		
		// Populate event options
		if (!empty($eventList))
		{
			foreach ($eventList as $event)
			{
				$eventName = htmlspecialchars($event->title);
		
				if ($comParams->get('enable_eventstartdateinname') && isset($event->startdate))
				{
					$startDate = JT::utilities()->getFormatedDate($event->startdate);
					$eventName .= ' (' . $startDate . ')';
				}
		
				if ($addSelectOption)
				{
					$options[] = HTMLHelper::_('select.option', (int) $event->xref_id, $eventName);
				}
				else
				{
					$options[] = HTMLHelper::_('select.option', (int) $event->eventid, $eventName);
				}
			}
		}
		
		return $options;

	}
	
	/**
	 * Method to get a list of options for a list input externally and not from xml.
	 *
	 * @return	array		An array of JHtml options.
	 *
	 * @since   2.1
	 */
	public function getOptionsExternally()
	{
		return $this->getOptions(false);
	}
}
