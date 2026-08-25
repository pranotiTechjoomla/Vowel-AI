<?php
/**
 * @package     Shika
 * @subpackage  com_tjlms
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

/**
 * Completion Rule Engine model - defines and evaluates course-level completion rule groups.
 *
 * A course's rule groups are implicitly ANDed together (every group must be satisfied).
 * Each group is either 'all' (every lesson in the group is required) or 'any'
 * (at least one lesson in the group is required).
 *
 * @since  5.0.3
 */
class TjlmsModelCompletionrules extends BaseDatabaseModel
{
	/**
	 * Returns a reference to a Table object, always creating it.
	 *
	 * @param   string  $type    The table type to instantiate
	 * @param   string  $prefix  A prefix for the table class name. Optional.
	 * @param   array   $config  Configuration array for model. Optional.
	 *
	 * @return  Table
	 *
	 * @since  5.0.3
	 */
	public function getTable($type = 'Completionrulegroup', $prefix = 'TjlmsTable', $config = array())
	{
		Table::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_tjlms/tables');

		return Table::getInstance($type, $prefix, $config);
	}

	/**
	 * Get the completion rule groups defined for a course, each with its member lessons.
	 *
	 * @param   int  $courseId  Course id
	 *
	 * @return  array
	 *
	 * @since  5.0.3
	 */
	public function getGroupsForCourse($courseId)
	{
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select($db->quoteName(array('id', 'group_type', 'title', 'ordering')))
			->from($db->quoteName('#__tjlms_completion_rule_groups'))
			->where($db->quoteName('course_id') . ' = ' . (int) $courseId)
			->order($db->quoteName('ordering') . ' ASC, ' . $db->quoteName('id') . ' ASC');

		$db->setQuery($query);
		$groups = $db->loadObjectList();

		foreach ($groups as $group)
		{
			$lessonQuery = $db->getQuery(true);
			$lessonQuery->select($db->quoteName(array('l.id', 'l.title')))
				->from($db->quoteName('#__tjlms_completion_rule_lessons', 'rl'))
				->join('INNER', $db->quoteName('#__tjlms_lessons', 'l') . ' ON ' . $db->quoteName('l.id') . ' = ' . $db->quoteName('rl.lesson_id'))
				->where($db->quoteName('rl.rule_group_id') . ' = ' . (int) $group->id);

			$db->setQuery($lessonQuery);
			$group->lessons = $db->loadObjectList();
		}

		return $groups;
	}

	/**
	 * Get the published lessons (structured + AI) of a course, for the rule-group builder's lesson picker.
	 *
	 * @param   int  $courseId  Course id
	 *
	 * @return  array
	 *
	 * @since  5.0.3
	 */
	public function getCourseLessons($courseId)
	{
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select($db->quoteName(array('id', 'title')))
			->from($db->quoteName('#__tjlms_lessons'))
			->where($db->quoteName('course_id') . ' = ' . (int) $courseId)
			->where($db->quoteName('state') . ' = 1')
			->order($db->quoteName('title') . ' ASC');

		$db->setQuery($query);

		return $db->loadObjectList();
	}

	/**
	 * Save a new completion rule group and its member lessons.
	 *
	 * @param   int     $courseId    Course id
	 * @param   string  $groupType   'all' or 'any'
	 * @param   array   $lessonIds   Lesson ids belonging to this group
	 * @param   string  $title       Optional admin-facing label
	 *
	 * @return  array  array('success' => bool, 'message' => string)
	 *
	 * @since  5.0.3
	 */
	public function saveGroup($courseId, $groupType, $lessonIds, $title = '')
	{
		$courseId  = (int) $courseId;
		$groupType = in_array($groupType, array('all', 'any')) ? $groupType : 'all';
		$lessonIds = array_filter(array_map('intval', (array) $lessonIds));

		if (!$courseId || empty($lessonIds))
		{
			return array('success' => false, 'message' => Text::_('COM_TJLMS_COMPLETIONRULE_INVALID_REQUEST'));
		}

		if ($groupType === 'any' && count($lessonIds) < 2)
		{
			return array('success' => false, 'message' => Text::_('COM_TJLMS_COMPLETIONRULE_ANY_NEEDS_TWO'));
		}

		$db = $this->getDbo();

		$row              = $this->getTable();
		$row->course_id   = $courseId;
		$row->group_type  = $groupType;
		$row->title       = $title;
		$row->ordering    = 0;
		$row->created_by  = Factory::getUser()->id;
		$row->created_on  = Factory::getDate()->toSql();

		if (!$row->store())
		{
			return array('success' => false, 'message' => $row->getError());
		}

		foreach ($lessonIds as $lessonId)
		{
			$lessonRow              = new stdClass;
			$lessonRow->rule_group_id = (int) $row->id;
			$lessonRow->lesson_id     = $lessonId;
			$db->insertObject('#__tjlms_completion_rule_lessons', $lessonRow);
		}

		return array('success' => true, 'message' => Text::_('COM_TJLMS_COMPLETIONRULE_SAVE_SUCCESS'));
	}

	/**
	 * Delete a completion rule group and its lesson memberships.
	 *
	 * @param   int  $groupId   Rule group id
	 * @param   int  $courseId  Course id, to confirm ownership
	 *
	 * @return  array  array('success' => bool, 'message' => string)
	 *
	 * @since  5.0.3
	 */
	public function deleteGroup($groupId, $courseId)
	{
		$row = $this->getTable();

		if (!$row->load((int) $groupId) || (int) $row->course_id !== (int) $courseId)
		{
			return array('success' => false, 'message' => Text::_('COM_TJLMS_COMPLETIONRULE_NOT_FOUND'));
		}

		$db    = $this->getDbo();
		$query = $db->getQuery(true);
		$query->delete($db->quoteName('#__tjlms_completion_rule_lessons'))
			->where($db->quoteName('rule_group_id') . ' = ' . (int) $groupId);
		$db->setQuery($query);
		$db->execute();

		if (!$row->delete())
		{
			return array('success' => false, 'message' => $row->getError());
		}

		return array('success' => true, 'message' => Text::_('COM_TJLMS_COMPLETIONRULE_DELETE_SUCCESS'));
	}

	/**
	 * Remove a lesson from every completion rule group it belongs to (e.g. when the lesson is
	 * being deleted/replaced). Any group left with zero member lessons is deleted too.
	 *
	 * @param   int  $lessonId  Lesson id
	 *
	 * @return  void
	 *
	 * @since  5.0.4
	 */
	public function removeLessonFromRules($lessonId)
	{
		$lessonId = (int) $lessonId;
		$db       = $this->getDbo();
		$query    = $db->getQuery(true);

		$query->select($db->quoteName('rule_group_id'))
			->from($db->quoteName('#__tjlms_completion_rule_lessons'))
			->where($db->quoteName('lesson_id') . ' = ' . $lessonId);
		$db->setQuery($query);
		$groupIds = $db->loadColumn();

		if (empty($groupIds))
		{
			return;
		}

		$deleteQuery = $db->getQuery(true);
		$deleteQuery->delete($db->quoteName('#__tjlms_completion_rule_lessons'))
			->where($db->quoteName('lesson_id') . ' = ' . $lessonId);
		$db->setQuery($deleteQuery);
		$db->execute();

		foreach ($groupIds as $groupId)
		{
			$countQuery = $db->getQuery(true);
			$countQuery->select('COUNT(*)')
				->from($db->quoteName('#__tjlms_completion_rule_lessons'))
				->where($db->quoteName('rule_group_id') . ' = ' . (int) $groupId);
			$db->setQuery($countQuery);

			if ((int) $db->loadResult() === 0)
			{
				$groupDeleteQuery = $db->getQuery(true);
				$groupDeleteQuery->delete($db->quoteName('#__tjlms_completion_rule_groups'))
					->where($db->quoteName('id') . ' = ' . (int) $groupId);
				$db->setQuery($groupDeleteQuery);
				$db->execute();
			}
		}
	}

	/**
	 * Find the completion rule group a specific lesson belongs to, if any, with its member
	 * lessons. Used to display what rule is configured for an AI lesson.
	 *
	 * @param   int  $lessonId  Lesson id
	 *
	 * @return  object|null
	 *
	 * @since  5.0.4
	 */
	public function getGroupForLesson($lessonId)
	{
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select($db->quoteName('rule_group_id'))
			->from($db->quoteName('#__tjlms_completion_rule_lessons'))
			->where($db->quoteName('lesson_id') . ' = ' . (int) $lessonId);
		$db->setQuery($query);
		$groupId = (int) $db->loadResult();

		if (!$groupId)
		{
			return null;
		}

		$groupQuery = $db->getQuery(true);
		$groupQuery->select($db->quoteName(array('id', 'group_type')))
			->from($db->quoteName('#__tjlms_completion_rule_groups'))
			->where($db->quoteName('id') . ' = ' . $groupId);
		$db->setQuery($groupQuery);
		$group = $db->loadObject();

		if (!$group)
		{
			return null;
		}

		$lessonsQuery = $db->getQuery(true);
		$lessonsQuery->select($db->quoteName(array('l.id', 'l.title')))
			->from($db->quoteName('#__tjlms_completion_rule_lessons', 'rl'))
			->join('INNER', $db->quoteName('#__tjlms_lessons', 'l') . ' ON ' . $db->quoteName('l.id') . ' = ' . $db->quoteName('rl.lesson_id'))
			->where($db->quoteName('rl.rule_group_id') . ' = ' . $group->id);
		$db->setQuery($lessonsQuery);
		$group->lessons = $db->loadObjectList();

		return $group;
	}

	/**
	 * Compute the rule-based completion status of every enrolled learner for a course, live -
	 * evaluated fresh on every call using the existing lesson-scoring helper, with no background
	 * plugin or cached status table involved. Returns an empty array (no-op) for any course that
	 * has no completion rule groups defined, so courses that don't use this feature are unaffected.
	 *
	 * @param   int  $courseId  Course id
	 *
	 * @return  array  array of object('user_id', 'name', 'total_groups', 'satisfied_groups', 'status')
	 *
	 * @since  5.0.4
	 */
	public function getLiveStatusForCourse($courseId)
	{
		$courseId = (int) $courseId;
		$groups   = $this->getGroupsForCourse($courseId);

		if (empty($groups))
		{
			return array();
		}

		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select($db->quoteName(array('eu.user_id', 'u.name')))
			->from($db->quoteName('#__tjlms_enrolled_users', 'eu'))
			->join('INNER', $db->quoteName('#__users', 'u') . ' ON ' . $db->quoteName('u.id') . ' = ' . $db->quoteName('eu.user_id'))
			->where($db->quoteName('eu.course_id') . ' = ' . $courseId)
			->where($db->quoteName('eu.state') . ' = 1')
			->order($db->quoteName('u.name') . ' ASC');

		$db->setQuery($query);
		$learners = $db->loadObjectList();

		if (empty($learners))
		{
			return array();
		}

		if (!class_exists('TjlmsLessonHelper'))
		{
			JLoader::register('TjlmsLessonHelper', JPATH_SITE . '/components/com_tjlms/helpers/lesson.php');
			JLoader::load('TjlmsLessonHelper');
		}

		$lessonHelper  = new TjlmsLessonHelper;
		$satisfiedTags = array('completed', 'passed');
		$results       = array();

		foreach ($learners as $learner)
		{
			$satisfiedGroups = 0;

			foreach ($groups as $group)
			{
				$groupSatisfied = $group->group_type !== 'any';

				foreach ($group->lessons as $lesson)
				{
					$scoreInfo = $lessonHelper->getLessonScorebyAttemptsgrading($lesson->id, $learner->user_id);
					$isDone    = !empty($scoreInfo->lesson_status) && in_array($scoreInfo->lesson_status, $satisfiedTags, true);

					if ($group->group_type === 'any' && $isDone)
					{
						$groupSatisfied = true;
						break;
					}

					if ($group->group_type !== 'any' && !$isDone)
					{
						$groupSatisfied = false;
						break;
					}
				}

				if ($groupSatisfied)
				{
					$satisfiedGroups++;
				}
			}

			$results[] = (object) array(
				'user_id'          => $learner->user_id,
				'name'             => $learner->name,
				'total_groups'     => count($groups),
				'satisfied_groups' => $satisfiedGroups,
				'status'           => $satisfiedGroups === count($groups) ? 'C' : 'I',
			);
		}

		return $results;
	}
}
