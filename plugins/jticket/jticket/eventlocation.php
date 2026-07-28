<?php
/**
 * @version    SVN: <svn_id>
 * @package    JTicketing
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2023 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later.
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Component\ComponentHelper;

/**
 * Class for getting event location details
 *
 * @package     JTicketing
 * @subpackage  component
 * @since       1.0
 */
class JticketApiResourceEventlocation extends ApiResource
{
	/**
	 * Get Event location based on event id
	 *
	 * @return  json event location details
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

		// Get location details
		$eventVenueData	= JT::model('venueform')->getItem($eventDetails->venue);
		$address = $eventDetails->venue > 0 ? $eventVenueData->address : $eventDetails->location;
		$event->locationDetails = $address;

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
