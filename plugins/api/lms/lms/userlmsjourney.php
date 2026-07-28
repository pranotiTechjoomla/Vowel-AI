<?php
// No direct access
defined('_JEXEC') or die;

jimport('joomla.plugin.plugin');

use Joomla\CMS\Factory;
use Joomla\CMS\Filter\InputFilter;

/**
 * User LMS Journey Api – getJourneys (GET).
 * Returns journeys for the current user with journey id/name and courses with each course status.
 *
 * @package     Joomla.Administrator
 * @subpackage  com_api
 *
 * @since       1.0
 */
class LmsApiResourceUserlmsjourney extends ApiResource
{
	protected $userId = 0;

	/**
	 * Function post
	 *
	 * @return void
	 */
	public function post()
	{
		$this->plugin->setResponse("Use GET method");

		return;
	}

	/**
	 * GET – getJourneys: returns [] journeys with journeyid, name, and courses (each course with status).
	 *
	 * @return void
	 */
	public function get()
	{
		$result = new stdClass;
		$this->userId = Factory::getUser()->id;

		if (!$this->userId)
		{
			$result->result = array();
			$result->total  = 0;
			$this->plugin->setResponse($result);
			return;
		}

		$db = Factory::getDbo();

		// User's journey assignments: journeyid, status (journey-level)
		$query = $db->getQuery(true)
			->select($db->quoteName(array('journeyid', 'status')))
			->from($db->quoteName('#__tjlms_user_journey'))
			->where($db->quoteName('userid') . ' = ' . (int) $this->userId);
		$db->setQuery($query);
		$userJourneys = $db->loadObjectList('journeyid');

		if (empty($userJourneys))
		{
			$result->result = array();
			$result->total  = 0;
			$this->plugin->setResponse($result);
			return;
		}

		$journeyIds = array_keys($userJourneys);

		// Journey details: id, title, description, courses (JSON)
		$query = $db->getQuery(true)
			->select($db->quoteName(array('id', 'title', 'description', 'courses', 'created_at')))
			->from($db->quoteName('#__tjlms_journey'))
			->where($db->quoteName('id') . ' IN (' . implode(',', array_map('intval', $journeyIds)) . ')');
		$db->setQuery($query);
		$journeys = $db->loadObjectList();

		// Helpers for course status (enrollment + tracking) and course name
		JLoader::import('components.com_tjlms.models.enrolment', JPATH_SITE);
		JLoader::import('components.com_tjlms.helpers.tracking', JPATH_SITE);
		JLoader::import('components.com_tjlms.helpers.courses', JPATH_SITE);
		$enrollmentModel   = new TjlmsModelEnrolment;
		$trackingHelper    = new ComtjlmstrackingHelper;
		$tjlmsCoursesHelper = new TjlmsCoursesHelper;

		$items = array();

		foreach ($journeys as $journey)
		{
			$userJourneyStatus = isset($userJourneys[$journey->id]) ? $userJourneys[$journey->id]->status : 'not-started';

			$item = new stdClass;
			$item->journeyid   = (int) $journey->id;
			$item->name       = $journey->title;
			$item->description = $journey->description;
			$item->journey_status = $userJourneyStatus;
			$item->courses    = array();

			$coursesJson = $journey->courses;
			if (!empty($coursesJson))
			{
				$coursesList = json_decode($coursesJson, true);
				if (is_array($coursesList))
				{
					foreach ($coursesList as $course)
					{
						$courseId = isset($course['id']) ? (int) $course['id'] : 0;

						if (!$courseId)
						{
							continue;
						}

						$courseItem = new stdClass;
						$courseItem->id     = $courseId;
						$courseItem->name   = $tjlmsCoursesHelper->courseName($courseId);
						$courseItem->status = 'not-started';
						$courseItem->completion_percentage = 0;

						$enrolled = $enrollmentModel->checkUserEnrollment($courseId, $this->userId);
						if ($enrolled)
						{
							$track = $trackingHelper->getCourseTrackEntry($courseId, $this->userId);
							$courseItem->completion_percentage = isset($track['completionPercent']) ? (float) $track['completionPercent'] : 0;
							if ($courseItem->completion_percentage >= 100)
							{
								$courseItem->status = 'completed';
							}
							elseif ($courseItem->completion_percentage > 0)
							{
								$courseItem->status = 'in-progress';
							}
							else
							{
								$courseItem->status = 'not-started';
							}
						}

						$item->courses[] = $courseItem;
					}
				}
			}

			$items[] = $item;
		}

		$result->result = $items;
		$result->total  = count($items);
		$this->plugin->setResponse($result);
	}
}
