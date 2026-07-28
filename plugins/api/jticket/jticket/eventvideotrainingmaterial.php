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
use Joomla\CMS\Filesystem\Folder;

/**
 * Class for getting event video training materials details
 *
 * @package     JTicketing
 * @subpackage  component
 * @since       1.0
 */
class JticketApiResourceEventvideotrainingmaterial extends ApiResource
{
	/**
	 * Get Event video training materials based on event id
	 *
	 * @return  json event video training materials details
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

		// Get Training Materials
		$result = array();

		// If folder doesn't exist return an empty array
		if (!Folder::exists(JPATH_SITE . '/components/com_tjlms/helpers'))
		{
			return $result;
		}

		$tjlmsLessonHelper = new TjlmsLessonHelper;
		$comtjlmsHelper   = new comtjlmsHelper;
		$techjoomlacommon = new TechjoomlaCommon;
		$uri              = JUri::getInstance();

		// Get Video Trainings
		foreach ($eventDetails->params['tjvideolesson']['lessons'] as $key => $lessonId)
		{
			$lessonDataObj  = $tjlmsLessonHelper->getLesson($lessonId);

			if ($lessonDataObj->state == '1')
			{
				$event->videoTrainingsMaterial[$key]['title'] = $lessonDataObj->title;
				$event->videoTrainingsMaterial[$key]['lessonFormat'] = $lessonDataObj->format;
				$event->videoTrainingsMaterial[$key]['lessonFormatImage'] = JUri::root(true) . '/media/com_tjlms/images/default/icons/' . $lessonDataObj->format . '.png';

				if ($lessonDataObj->course_id > 0)
				{
					$event->videoTrainingsMaterial[$key]['lessonURL'] = $comtjlmsHelper->tjlmsRoute('index.php?option=com_tjlms&view=lesson&lesson_id=' . $lessonId . "&returnUrl=" . base64_encode($uri->toString() . "#tab7"));
				}
				else
				{
					$menuItemID            = $techjoomlacommon->getItemId('index.php?option=com_tjlms&view=lessons');
					$event->videoTrainingsMaterial[$key]['lessonURL'] = $comtjlmsHelper->tjlmsRoute('index.php?option=com_tjlms&view=lesson&lesson_id=' . $lessonId . "&returnUrl=" . base64_encode($uri->toString() . "#tab7") . '&Itemid=' . $menuItemID, false);
				}

				break;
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
