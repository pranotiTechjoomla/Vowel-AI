<?php
/**
 * @version    SVN: <svn_id>
 * @package    JTicketing
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2023 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later.
 */

defined('_JEXEC') or die;

jimport('joomla.utilities.date');

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\HTML\HTMLHelper;

/**
 * Class for getting event schedule details
 *
 * @package     JTicketing
 * @subpackage  component
 * @since       1.0
 */
class JticketApiResourceEventschedule extends ApiResource
{
	/**
	 * Get Event schedule based on event id
	 *
	 * @return  json event schedule details
	 *
	 * @since   1.0
	 */
	public function get()
	{
		$com_params           = ComponentHelper::getParams('com_jticketing');
		$input   = Factory::getApplication()->input;
		$eventid = $input->get('eventid', '0', 'INT');
		$userId = Factory::getUser()->id;

		$res	=	new stdClass;
		$res->result = array();
		$res->empty_message = '';

		if (empty($eventid))
		{
			$res->empty_message = Text::_("COM_JTICKETING_INVALID_EVENT");

			return $this->plugin->setResponse($res);
		}

		$integrationSource = JT::getIntegration();
		$eventClass        = JT::event($eventid, $integrationSource);

		$jticketingEventModel = JT::model('EventForm');
		$eventDetails         = $jticketingEventModel->getItem($eventid);

		$event = new stdClass;
		$event->id = $eventDetails->id;
		$event->title = $eventDetails->title;
		$event->alias = $eventDetails->alias;
		$event->catid = $eventDetails->catid;

		// Get subevent & session details
		if(!empty($eventDetails->subevents))
		{
			$subEventDetails = array();
			$subEvents = $eventDetails->subevents;
			$i=0;

			foreach($subEvents as $sub)
			{
				$sub->subEventArray['title'] = $sub->title;

				$sessionEventData = JT::event($sub->id);

				$sessionEvents = $sessionEventData->loadSubEvent($sessionEventData->id);

				if (!empty($sessionEvents))
				{
					$j=0;
					foreach($sessionEvents as $session){
						$sub->subEventArray['sessionDetails'][$j]['sessionstartDate'] = HTMLHelper::date($session->startdate, Text::_('h:i A'), true);
						$sub->subEventArray['sessionDetails'][$j]['sessionendDate'] = HTMLHelper::date($session->enddate, Text::_('h:i A'), true);
						$sub->subEventArray['sessionDetails'][$j]['sessionTitle'] = $session->title;
						$j++;
					}
				}
				$i++;

				array_push($subEventDetails, $sub->subEventArray);
			}
		}
		$event->schedule = $subEventDetails;

		if (!empty($event) & !empty($event->id))
		{
			$res->result = $event;
		}
		else
		{
			$res->err_message = Text::_("COM_JTICKETING_NO_EVENT_DATA");
		}

		$this->plugin->setResponse($res);
	}
}
