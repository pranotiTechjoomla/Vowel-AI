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
 * Class for getting event gallery details
 *
 * @package     JTicketing
 * @subpackage  component
 * @since       1.0
 */
class JticketApiResourceEventgallery extends ApiResource
{
	/**
	 * Get Event gallery based on event id
	 *
	 * @return  json event gallery details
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

		// Get Gallery Details
		if ($com_params->get('venue_gallery', '', 'INT') && !empty($eventDetails->gallery))
		{
			if (!empty($eventDetails->gallery))
			{
				$eventDetails->venueGallery = $eventDetails->gallery;
				$galleryCount             = count($eventDetails->gallery);

				if ($galleryCount)
				{
					$eventVideoData = array();
					$eventImageData = array();

					for ($i = 0; $i <= $galleryCount; $i++)
					{
						if (isset($eventDetails->gallery[$i]->type))
						{
							$eventContentType = substr($eventDetails->gallery[$i]->type, 0, 5);

							if ($eventContentType == 'image')
							{
								$eventImage = array();
								$eventVideo['img_path'] = $eventDetails->gallery[$i]->media;
								$eventVideo['img_s_path'] = $eventDetails->gallery[$i]->media_s;
								$eventVideo['img_m_path'] = $eventDetails->gallery[$i]->media_m;
								$eventVideo['img_l_path'] = $eventDetails->gallery[$i]->media_l;
								array_push($eventImageData, $eventVideo);
							}
							elseif ($eventContentType == 'video')
							{
								JLoader::import('components.com_jticketing.helpers.media', JPATH_SITE);
								$jticketingMediaHelper = new JticketingMediaHelper;

								$eventVideoType = substr($eventDetails->gallery[$i]->type, 6);

								$videoId  = jticketingMediaHelper::videoId($eventVideoType, $eventDetails->gallery[$i]->media);
								$srclink = "https://www.youtube.com/embed/" . $videoId;
								$eventVideo = array();
								$eventVideo['srclink'] = $srclink;
								$eventVideo['thumbSrc'] = JticketingMediaHelper::videoThumbnail($eventVideoType, $videoId);
								array_push($eventVideoData, $eventVideo);
							}
						}
					}
				}
				$event->eventImageData = $eventImageData;
				$event->eventVideoData = $eventVideoData;
			}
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
