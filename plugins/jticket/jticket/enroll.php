<?php
/**
 * @version    SVN: <svn_id>
 * @package    JTicketing
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2023 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later.
 */

defined('_JEXEC') or die;

jimport('joomla.plugin.plugin');;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

/**
 * Class for enrollment
 *
 * @package     JTicketing
 * @subpackage  component
 * @since       1.0
 */
class JticketApiResourceEnroll extends ApiResource
{
	/**
	 * Enroll to event based on event id & user id
	 *
	 * @return  json success/false
	 *
	 * @since   1.0
	 */
	public function post()
	{
		$input = Factory::getApplication()->input;
		$file = Factory::getApplication()->input->files->get('com_jticketing_ticket_UploadFile');
		$eventId = $input->get('eventId', '0', 'INT');
		$userId = Factory::getUser()->id;
		$notify = $input->get('notify', '0', 'INT');

		$res = new stdClass;
		require_once JPATH_SITE . "/components/com_jticketing/includes/jticketing.php";
		require_once JPATH_SITE . "/components/com_jticketing/includes/defines.php";

		// Check if event id is empty
		if (empty($eventId))
		{
			ApiError::raiseError(400, Text::_('PLG_API_JTICKETING_ENROLLMENT_REQUIRED_EVENT_ID'));

			return;
		}
		else
		{
			$jticketingEventModel = JT::model('EventForm');
			$eventDetails         = $jticketingEventModel->getItem($eventId);

			// Check the event is exist or not
			if (empty($eventDetails->id))
			{
				ApiError::raiseError(400, Text::_('PLG_API_JTICKETING_ENROLLMENT_EVENT_DATA_NOT_FOUND'));

				return;
			}
		}

		// Check if user id is empty
		if (empty($userId))
		{
			ApiError::raiseError(400, Text::_('PLG_API_USERS_USER_DOES_NOT_EXIST_MESSAGE'));

			return;
		}
		else
		{
			// Check user is exist or not
			$user = Factory::getUser($userId);

			if (empty($user->id))
			{
				ApiError::raiseError(400, Text::_('PLG_API_USERS_USER_DOES_NOT_EXIST_MESSAGE'));

				return;
			}
		}

		// check user already enrolled to this training or not
		$table = JT::table("integrationxref");

		$isBought = 0;
		$integrationXrefDetails = $table->load(['eventid' => $eventId, 'source' => 'com_jticketing']);

		if ($integrationXrefDetails)
		{
			$integrationId = $table->get('id');

			$attendeeModel = JT::model('attendees', array("ignore_request" => true));
			$isBought = count(
							$attendeeModel->getAttendees(
							array('event_id' => $integrationId,
								'owner_id' => $userId,
								'status' => COM_JTICKETING_CONSTANT_ATTENDEE_STATUS_APPROVED
							)
						));
		}

		if ($isBought > 0)
		{
			$res->message = Text::_('PLG_API_JTICKETING_ENROLLMENT_MSG_ALREADY_ENROLLED');
			$this->plugin->setResponse($res);

			return;
		}


		// Store errors here
		$errors = [];

		// Enrollment Params
		$data = array();

		// Mandatory params
		$data['userId'] = $userId;
		$data['eventId'] = $eventId;

		// Not mandatory params
		$data['notify'] = $notify;

		if (!empty($data))
		{
			if (!empty($file['name']))
			{
				$fileName = $file['name'];
				$fileSize = $file['size'];
				$fileExtension = strtolower(end(explode('.',$fileName)));

				// These will be the only file extensions allowed
				$fileExtensionsAllowed = ['jpeg', 'jpg', 'png', 'pdf', 'doc', 'docx'];

				// Check the file extension
				if (! in_array($fileExtension, $fileExtensionsAllowed))
				{
					$errors[] = Text::_('PLG_API_JTICKETING_ENROLLMENT_FILE_EXTENSION_NOT_ALLOWED');
				}

				// Check the File Size
				if ($fileSize > 20000000) {
					$errors[] = Text::_('PLG_API_JTICKETING_ENROLLMENT_FILE_SIZE_EXCLUDED');
				}

				$data['attendee_fields']['com_jticketing_ticket_UploadFile'] = $file;
			}

			if (empty($errors))
			{
				// Enroll to event
				$enrollModelObj = BaseDatabaseModel::getInstance('Enrollment', 'JticketingModel', array('ignore_request' => true));
				$result = $enrollModelObj->save($data);


				// Enroll to subevents
				//$subevent = JT::event()->loadSubEvent($eventId);

				if(!empty($subevent))
				{
					foreach ($subevent AS $key => $event)
					{
						// Enrollment Params
						$subEventData = array();

						// Mandatory params
						$subEventData['userId'] = $userId;
						$subEventData['eventId'] = $event->id;

						// Not mandatory params
						$subEventData['notify'] = 0;

						$enrollModelObj->save($subEventData);
					}
				}

				if ($result)
				{
					$integrationXrefDetails = $table->load(['eventid' => $eventId, 'source' => 'com_jticketing']);
					$integrationId = $table->get('id');
					$attendeeModel = JT::model('attendees', array("ignore_request" => true));


					$parentEventAttendeeDetails =
									$attendeeModel->getAttendees(
									array('event_id' => $integrationId,
										'owner_id' => $userId,
										'status' => COM_JTICKETING_CONSTANT_ATTENDEE_STATUS_APPROVED
									)
								);

					$res->eventId = $eventId;
					$res->owner_id = $userId;
					$res->enrollment_id = $parentEventAttendeeDetails[0]->enrollment_id;
					$res->attendeeId = $parentEventAttendeeDetails[0]->id;
					$res->message = Text::_('PLG_API_JTICKETING_ENROLLMENT_MSG_SUCCESS');

				}
				else
				{
					$res->message = Text::_('PLG_API_JTICKETING_ENROLLMENT_MSG_FAILED');
				}
			}
			else
			{
				ApiError::raiseError("400", implode("\n", $errors));

				return;
			}
		}
		else
		{
			$res->message = Text::_('PLG_API_JTICKETING_ENROLLMENT_MSG_FAILED');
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
	public function get()
	{
		$this->plugin->err_code = 405;
		$this->plugin->err_message = Text::_("COM_JTICKETING_SELECT_POST_METHOD");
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
		$this->plugin->err_message = Text::_("COM_JTICKETING_SELECT_POST_METHOD");
		$this->plugin->setResponse(null);
	}
}
