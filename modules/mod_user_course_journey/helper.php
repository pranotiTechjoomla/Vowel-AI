<?php
defined('_JEXEC') or die;

JLoader::import('components.com_tjlms.helpers.courses', JPATH_SITE);

class ModUserCourseJourneyHelper
{
    public static function getUserCourses($user_id)
    {
        if (empty($user_id)) {
            return [];
        }

        $db = JFactory::getDbo();

        // Fetch all journey IDs for the user
        $query = $db->getQuery(true)
            ->select('journeyid')
            ->from('#__tjlms_user_journey')
            ->where('userid = ' . (int) $user_id);
            // Uncomment the line below to filter by active journeys
            // ->where('status = "active"');
        $db->setQuery($query);
        $journey_ids = $db->loadColumn();

        if (empty($journey_ids)) {
            return [];
        }

        // Fetch details for all journeys associated with the user
        $query = $db->getQuery(true)
            ->select('jc.title, jc.id, jc.courses, jc.description')
            ->from('#__tjlms_journey AS jc')
            ->where('jc.id IN (' . implode(',', array_map('intval', $journey_ids)) . ')');
        $db->setQuery($query);
        $journeys = $db->loadObjectList();

        $tjlmsCoursesHelper = new TjlmsCoursesHelper;
        foreach ($journeys as $journey) {
            if (!empty($journey->courses)) {
                $coursesList = json_decode($journey->courses, true);
                if (is_array($coursesList)) {
                    foreach ($coursesList as $idx => $course) {
                        $courseId = isset($course['id']) ? (int) $course['id'] : 0;
                        if ($courseId) {
                            $coursesList[$idx]['name'] = $tjlmsCoursesHelper->courseName($courseId);
                        }
                    }
                    $journey->courses = json_encode($coursesList);
                }
            }
        }

        return $journeys;
    }
}
