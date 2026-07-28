<?php
/**
 * @version    SVN: <svn_id>
 * @package    JTicketing
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2015 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later.
 */

defined('_JEXEC') or die;
jimport('joomla.plugin.plugin');

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Router\Route;

/**
 * Class for getting user events based on user id
 *
 * @package     JTicketing
 * @subpackage  component
 * @since       1.0
 */
class JticketApiResourceEventlist extends ApiResource
{
	/**
	 * Get Event data
	 *
	 * @return  json user list
	 *
	 * @since   1.0
	 */
	public function get()
	{
		$com_params  = ComponentHelper::getParams('com_jticketing');
		$integration = $com_params->get('integration');

		$input       = Factory::getApplication()->input;

		$search = $input->get('search', '', 'STRING');
		$catid = $input->get('catid', '', 'INTEGER');
		$userid = $input->get('userid', '', 'INT');
		$filterArray = $input->get('filter', '', 'ARRAY');
		$events_to_show = $filterArray['events_to_show'];
		$filter_ongoing_upcoming_past = $filterArray['filter_ongoing_upcoming_past'];
		$time_specification = $filterArray['time_specification'];


		$filter['search'] = $search;
		$filter['category_id'] = $catid;
		$filter['events_to_show'] = (!empty($events_to_show)) ? $events_to_show: 'ongoingUpcoming';
		$filter['filter_ongoing_upcoming_past'] = $filter_ongoing_upcoming_past;
		$filter['time_specification'] = $time_specification;

		$res	=	new stdClass;
		$res->result = array();
		$res->empty_message = '';

		$jticketingmainhelper = new jticketingmainhelper;
		$plugin = PluginHelper::getPlugin('api', 'jticket');
		$events = $jticketingmainhelper->GetUserEventsAPI($userid, '', $filter);

		require_once JPATH_SITE . "/components/com_jticketing/includes/jticketing.php";
		JLoader::import('components.com_tjcertificate.includes.tjcertificate', JPATH_ADMINISTRATOR);
		JLoader::import('components.com_tjcertificate.models.certificates', JPATH_SITE);

		$certificatesModel = BaseDatabaseModel::getInstance('Certificates', 'TjCertificateModel', array('ignore_request' => true));
		$certificatesModel->setState('filter.user_id', Factory::getUser()->id);
		$certificatesModel->setState('filter.client', 'com_jticketing.event');

		$table = JT::table("integrationxref");

		require_once JPATH_SITE . "/components/com_jticketing/includes/jticketing.php";

		foreach ($events as $ev => $event)
		{
			// Get location details
			$eventVenueData	= JT::model('venueform')->getItem($event->venue);
			$address = $event->venue > 0 ? $eventVenueData->address : $event->location;
			$events[$ev]->location = $address;
			$events[$ev]->catid = (string)$event->catid;

			// Date Format
			$events[$ev]->startdate = HTMLHelper::date($events[$ev]->startdate, Text::_('l, jS F Y'), true);
			$events[$ev]->enddate = HTMLHelper::date($events[$ev]->enddate, Text::_('l, jS F Y'), true);

			// Event Image
			$modelMedia = BaseDatabaseModel::getInstance('Media', 'JticketingModel');
			$eventImagePath = $com_params->get('jticketing_media_upload_path', 'media/com_jticketing/events');
			$eventMainImage = $modelMedia->getEventMedia($event->id, 'com_jticketing.event', 0);

			foreach ($eventMainImage as $image)
			{
				if (isset($image->media_id))
				{
					$mediaConfig = array();
					$mediaConfig['id'] = $image->media_id;

					$filetable = Table::getInstance('Files', 'TJMediaTable');

					// Load the object based on the id or throw a warning.
					$filetable->load($image->media_id);

					$mediaType = explode(".", $filetable->type);

					$singleImgPath = $eventImagePath . '/' . $mediaType[0] . 's';

					$mediaConfig['uploadPath'] = $singleImgPath;

					$mediaImage = TJMediaStorageLocal::getInstance($mediaConfig);
					$imgparams = json_decode($mediaImage->params);

					if ($imgparams->detail == 0)
					{
						$events[$ev]->image = $mediaImage->media_l;
					}
					else
					{
						$events[$ev]->coverImage = $mediaImage->media_l;
					}

					if (empty($events[$ev]->image->media))
					{
						$events[$ev]->image->media = Uri::root() . 'media/com_jticketing/images/default-event-image.png';
						$events[$ev]->image->media_s = Uri::root() . 'media/com_jticketing/images/default-event-image.png';
						$events[$ev]->image->media_l = Uri::root() . 'media/com_jticketing/images/default-event-image.png';
						$events[$ev]->image->media_m = Uri::root() . 'media/com_jticketing/images/default-event-image.png';
					}
				}
			}

			if ($integration == 4)
			{
				$events[$ev]->image = '/media/com_easysocial/avatars/event/' . $event->id . '/';
			}

			if ($events[$ev]->image)
			{
				$events[$ev]->image = $events[$ev]->image;
			}
			else
			{
				$events[$ev]->image = Route::_(Uri::base() . 'media/com_jticketing/images/default-event-image.png');
			}

			// Check user enrolled to this training or not
			$integrationXrefDetails = $table->load(['eventid' => $event->id, 'source' => 'com_jticketing']);
			$integrationId = $table->get('id');
			$attendeeModel = JT::model('attendees', array("ignore_request" => true));

			$parentEventAttendeeDetails =
							$attendeeModel->getAttendees(
							array('event_id' => $integrationId,
								'owner_id' => Factory::getUser()->id
							)
						);

			$events[$ev]->userEnrolled = ($parentEventAttendeeDetails[0]->id > 0) ? 1 : 0;
			$events[$ev]->userEnrollmentStatus = $parentEventAttendeeDetails[0]->status;

			// Event Long Description
			$events[$ev]->long_description = strip_tags($event->long_description);

			// Event Certificates
			$certificatesModel->setState('filter.client_id', $event->id);
			$certificates = $certificatesModel->getItems();

			if (empty($certificates))
			{
				$events[$ev]->certificateLink = "";
			}
			else
			{
				if ($userid)
				{
					foreach ($certificates as $i => $item)
					{
						if($item->client_id == $event->id)
						{
							$certificateObj = TJCERT::Certificate($item->id);
							$certificateLink  = $certificateObj->getDownloadUrl($urlOpts, false);
							$events[$ev]->certificateLink = $certificateLink;
						}
					}
				}
			}
		}

		if ($events)
		{
			$res->result    = $events;
		}
		else
		{
			$res->result = array();
			$res->empty_message = Text::_("COM_JTICKETING_EVENT_NO_DATA_FOUND");
		}

		$this->plugin->setResponse($res);
	}

	/**
	 * Post Method
	 *
	 * @return  void
	 *
	 * @since   1.0
	 */
	public function post()
	{
		$this->plugin->err_code = 405;
		$this->plugin->err_message = Text::_("COM_JTICKETING_SELECT_GET_METHOD");
		$this->plugin->setResponse(null);
	}

	/**
	 * Put method
	 *
	 * @return  void
	 *
	 * @since   1.0
	 */
	public function put()
	{
		$this->plugin->err_code = 405;
		$this->plugin->err_message = Text::_("COM_JTICKETING_SELECT_GET_METHOD");
		$this->plugin->setResponse(null);
	}

	/**
	 * Delete method
	 *
	 * @return  void
	 *
	 * @since   1.0
	 */
	public function delete()
	{
		$this->plugin->err_code = 405;
		$this->plugin->err_message = Text::_("COM_JTICKETING_SELECT_GET_METHOD");
		$this->plugin->setResponse(null);
	}
}
