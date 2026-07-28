<?php
/**
 * @version    SVN: <svn_id>
 * @package    JTicketing
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2023 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later.
 */

defined('_JEXEC') or die;

jimport('joomla.plugin.plugin');

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Router\Route;
use Joomla\CMS\HTML\HTMLHelper;

/**
 * Class for getting ticket details
 *
 * @package     JTicketing
 * @subpackage  component
 * @since       1.0
 */
class JticketApiResourceEventdetails extends ApiResource
{
	/**
	 * Get Event details based on event id
	 *
	 * @return  json event details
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
		$event->short_description = strip_tags($eventDetails->short_description);
		$event->long_description = strip_tags($eventDetails->long_description);
		$event->online_events = $eventDetails->online_events;

		$event->startdate = HTMLHelper::date($eventDetails->startdate, Text::_('l, jS F Y'), true);
		$event->enddate = HTMLHelper::date($eventDetails->enddate, Text::_('l, jS F Y'), true);
		$event->booking_start_date = $eventDetails->booking_start_date;
		$event->booking_end_date = $eventDetails->booking_end_date;

		if ($eventDetails->image)
		{
			$imagePath = $eventDetails->image->media;
		}
		else
		{
			$imagePath = Route::_(Uri::base() . 'media/com_jticketing/images/default-event-image.png');
		}

		$event->image = $imagePath;

		// Check user enrolled to this training or not
		$table = JT::table("integrationxref");
		$integrationXrefDetails = $table->load(['eventid' => $eventDetails->id, 'source' => 'com_jticketing']);
		$integrationId = $table->get('id');
		$attendeeModel = JT::model('attendees', array("ignore_request" => true));

		$parentEventAttendeeDetails =
						$attendeeModel->getAttendees(
						array('event_id' => $integrationId,
							'owner_id' => $userId,
							'status' => COM_JTICKETING_CONSTANT_ATTENDEE_STATUS_APPROVED
						)
					);

		// Get location details
		$eventVenueData	= JT::model('venueform')->getItem($eventDetails->venue);
		$address = $eventDetails->venue > 0 ? $eventVenueData->address : $eventDetails->location;
		$event->locationDetails = $address;

		$event->userEnrolled = ($parentEventAttendeeDetails[0]->id > 0) ? 1 : 0;
		
		if(!empty($parentEventAttendeeDetails[0]->id))
		{
			$event->enrollment_id = $parentEventAttendeeDetails[0]->enrollment_id;
		}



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
