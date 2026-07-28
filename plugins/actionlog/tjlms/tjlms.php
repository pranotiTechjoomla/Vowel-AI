<?php
/**
 * @package     PeopleSuggest
 * @subpackage  Plg_Actionlog_PeopleSuggest
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (c) 2009-2018 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later.
 */

// No direct access.
defined('_JEXEC') or die();

JLoader::register('ActionlogsHelper', JPATH_ADMINISTRATOR . '/components/com_actionlogs/helpers/actionlogs.php');
JLoader::import('components.com_tjlms.includes.tjlms', JPATH_ADMINISTRATOR);

use Joomla\CMS\Factory;
use Joomla\CMS\Filesystem\File;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

jimport('joomla.application.component.helper');

/**
 * People Suggest Actions Logging Plugin.
 *
 * @since  1.3.1
 */
class PlgActionlogTjlms extends CMSPlugin
{
	/**
	 * Application object.
	 *
	 * @var    JApplicationCms
	 * @since  1.3.1
	 */
	protected $app;

	/**
	 * Database object.
	 *
	 * @var    JDatabaseDriver
	 * @since  1.3.1
	 */
	protected $db;

	/**
	 * Constructor - Function used as a contructor
	 *
	 * @param   object  $subject  The object to observe
	 * @param   array   $config   An array that holds the plugin configuration
	 *
	 * @since  1.3.1
	 */
	public function __construct($subject, $config)
	{
		parent::__construct($subject, $config);

		$CoursesHelperPath = JPATH_SITE . '/components/com_tjlms/helpers/courses.php';

		if (!class_exists('TjlmsCoursesHelper'))
		{
			JLoader::register('TjlmsCoursesHelper', $CoursesHelperPath);
			JLoader::load('TjlmsCoursesHelper');
		}

		$this->TjlmsCoursesHelper = new TjlmsCoursesHelper;
	}

	/**
	 * Proxy for ActionlogsModelUserlog addLog method
	 *
	 * This method adds a record to #__action_logs contains (message_language_key, message, date, context, user)
	 *
	 * @param   array   $messages            The contents of the messages to be logged
	 * @param   string  $messageLanguageKey  The language key of the message
	 * @param   string  $context             The context of the content passed to the plugin
	 * @param   int     $userId              ID of user perform the action, usually ID of current logged in user
	 *
	 * @return  void
	 *
	 * @since   1.3.1
	 */
	protected function addLog($messages, $messageLanguageKey, $context, $userId = null)
	{
		/** @var \Joomla\Component\Actionlogs\Administrator\Model\ActionlogModel $model */
		$model = $this->app->bootComponent('com_actionlogs')
			->getMVCFactory()->createModel('Actionlog', 'Administrator', ['ignore_request' => true]);

		$model->addLog($messages, $messageLanguageKey, $context, $userId);
	}

	/**
	 * On recommending a friend
	 *
	 * Method is called after a user recommends a friend to his friend
	 * This method logs which user recommended which user to which user
	 *
	 * @param   INT     $courseId       course id of course created
	 * @param   INT     $courseCreator  user id of user who created the course
	 * @param   STRING  $courseTitle    user id of user who was recommended
	 *
	 * @return  void
	 *
	 * @since   1.3.1
	 */
	public function onAfterCourseCreation($courseId, $courseCreator, $courseTitle)
	{
		if (!$this->params->get('logActionForCourseCreate', 1))
		{
			return;
		}

		$option = $this->app->input->getCmd('option');
		$action = 'COURSE_CREATED';

		// Course URL to redirect from stream to course landing page.
		$courseUrl = 'index.php?option=com_tjlms&view=modules&course_id=' . $courseId;

		$messageLanguageKey = 'PLG_ACTIONLOG_TJLMS_COURSE_CREATED';

		$message = array(
			'action'      => $action,
			'username'    => Factory::getUser($courseCreator)->username,
			'accountlink' => 'index.php?option=com_users&task=user.edit&id=' . $courseCreator,
			'coursename'  => $courseTitle,
			'courselink'  => $courseUrl,
		);

		$this->addLog(array($message), $messageLanguageKey, $option, $courseCreator);
	}

	/**
	 * Function used as a trigger after user successfully enrolled  for a course.
	 *
	 * @param   INT  $actorId      user has been enrolled
	 * @param   INT  $state        Enrollment state
	 * @param   INT  $courseId     course ID
	 * @param   INT  $enrolledBy   user who enrolled the actor
	 * @param   INT  $notify_user  send notification or Not
	 *
	 * @return  void
	 *
	 * @since  1.3.1
	 */
	public function onAfterCourseEnrol($actorId, $state, $courseId, $enrolledBy, $notify_user = 1)
	{
		if (!$this->params->get('logActionForCourseEnrol', 1))
		{
			return;
		}

		$option = $this->app->input->getCmd('option');
		$action = 'ENROLL';

		// Course URL to redirect from stream to course landing page.
		$courseUrl = 'index.php?option=com_tjlms&view=modules&course_id=' . $courseId;

		$courseTitle = TjLms::Course($courseId)->title;

		$message               = array();
		$message['action']     = $action;
		$message['coursename'] = $courseTitle;
		$message['courselink'] = $courseUrl;

		if ($actorId == $enrolledBy)
		{
			$message['username']    = Factory::getUser($actorId)->username;
			$message['accountlink'] = 'index.php?option=com_users&task=user.edit&id=' . $actorId;
			$messageLanguageKey     = 'PLG_ACTIONLOG_TJLMS_ENROLL';
		}
		else
		{
			$message['enrollbyusername']    = Factory::getUser($enrolledBy)->username;
			$message['enrollbyaccountlink'] = 'index.php?option=com_users&task=user.edit&id=' . $enrolledBy;
			$message['enrolltousername']    = Factory::getUser($actorId)->username;
			$message['enrolltoaccountlink'] = 'index.php?option=com_users&task=user.edit&id=' . $actorId;
			$messageLanguageKey             = 'PLG_ACTIONLOG_TJLMS_ENROLL_BY';
		}

		$this->addLog(array($message), $messageLanguageKey, $option, $enrolledBy);
	}

	/**
	 * On after enrollment delete logging method.
	 *
	 * Trigger: onAfterEnrolementsDelete (note: typo in core event name). Called when enrollments are removed from manage enrollments.
	 *
	 * @param   array  $cid           Deleted enrollment IDs.
	 * @param   array  $enrollDetails Enrollment id => object (course_id, user_id) for each deleted enrollment.
	 * @return  void
	 *
	 * @since   1.3.41
	 */
	public function onAfterEnrolementsDelete($cid, $enrollDetails = array())
	{
		if (!$this->params->get('logActionForEnrollmentDelete', 1))
		{
			return;
		}

		$cid = (array) $cid;
		$enrollDetails = is_array($enrollDetails) ? $enrollDetails : array();
		$user = Factory::getUser();
		$context = 'com_tjlms';

		foreach ($cid as $enrollmentId)
		{
			$enrollmentId = (int) $enrollmentId;
			if ($enrollmentId <= 0)
			{
				continue;
			}

			$detail = isset($enrollDetails[$enrollmentId]) ? $enrollDetails[$enrollmentId] : null;
			if (!$detail || !isset($detail->course_id) || !isset($detail->user_id))
			{
				continue;
			}

			$courseId   = (int) $detail->course_id;
			$enrolledUserId = (int) $detail->user_id;
			$courseUrl  = 'index.php?option=com_tjlms&view=modules&course_id=' . $courseId;
			$courseTitle = '';
			try
			{
				$courseInfo = TjLms::Course($courseId);
				$courseTitle = $courseInfo ? $courseInfo->title : '';
			}
			catch (Exception $e)
			{
				$courseTitle = '';
			}
			$enrolledUser = Factory::getUser($enrolledUserId);
			$enrolledUsername = $enrolledUser->id ? $enrolledUser->username : ('ID: ' . $enrolledUserId);

			$message = array(
				'id'               => $enrollmentId,
				'action'           => 'delete',
				'type'             => 'PLG_ACTIONLOG_TJLMS_ENROLLMENT_TYPE',
				'enrollmentid'     => $enrollmentId,
				'courseid'         => $courseId,
				'coursename'       => $courseTitle,
				'courselink'       => $courseUrl,
				'enrolleduserid'   => $enrolledUserId,
				'enrolledusername' => $enrolledUsername,
				'enrolleduserlink' => 'index.php?option=com_users&task=user.edit&id=' . $enrolledUserId,
				'userid'           => $user->id,
				'username'         => $user->username,
				'accountlink'      => 'index.php?option=com_users&task=user.edit&id=' . $user->id,
			);

			$this->addLog(array($message), 'PLG_ACTIONLOG_TJLMS_ENROLLMENT_DELETED', $context, $user->id);
		}
	}

	/**
	 * Function used as a trigger after user send a recommendation for course successfully.
	 *
	 * @param   INT  $todoId  Todo table Id
	 * @param   INT  $to      User to whom recommended
	 * @param   INT  $from    User who recommend
	 * @param   INT  $params  Course which is recommended
	 *
	 * @return  void
	 *
	 * @since  1.3.1
	 */
	public function onAfterRecommend($todoId, $to, $from, $params)
	{
		if (!$this->params->get('logActionForCourseRecommend', 1))
		{
			return;
		}

		if ($params['element'] == 'com_tjlms.course')
		{
			$option = $this->app->input->getCmd('option');
			$action = 'COURSE_RECOMMENDED';

			// Course URL to redirect from stream to course landing page.
			$courseUrl = 'index.php?option=com_tjlms&view=modules&course_id=' . $params['element_id'];

			$message                    = array();
			$message['action']          = $action;
			$message['coursename']      = $params['element_title'];
			$message['courselink']      = $courseUrl;
			$message['recommendbyname'] = Factory::getUser($from)->username;
			$message['recommendbylink'] = 'index.php?option=com_users&task=user.edit&id=' . $from;
			$message['recommendtoname'] = Factory::getUser($to)->username;
			$message['recommendtolink'] = 'index.php?option=com_users&task=user.edit&id=' . $to;
			$messageLanguageKey         = 'PLG_ACTIONLOG_TJLMS_RECOMMEND_COURSE';

			$this->addLog(array($message), $messageLanguageKey, $option, $from);
		}
	}

	/**
	 * Function used as a trigger after user complete a course.
	 *
	 * @param   INT  $actorId   User to completed the course
	 * @param   INT  $courseId  Course ID
	 *
	 * @return  void
	 *
	 * @since  1.3.1
	 */
	public function onAfterCourseCompletion($actorId, $courseId)
	{
		if (!$this->params->get('logActionForCourseCompletion', 1))
		{
			return;
		}

		// Action performed
		$action   = 'COURSE_COMPLETED';
		$option   = $this->app->input->getCmd('option');
		$username = Factory::getUser($actorId)->username;

		// Course URL to redirect from stream to course landing page.
		$courseUrl = 'index.php?option=com_tjlms&view=modules&course_id=' . $courseId;
		$courseTitle = TjLms::Course($courseId)->title;
		$messageLanguageKey = 'PLG_ACTIONLOG_TJLMS_COURSE_COMPLETED';

		$message = array(
			'action'      => $action,
			'username'    => $username,
			'accountlink' => 'index.php?option=com_users&task=user.edit&id=' . $actorId,
			'coursename'  => $courseTitle,
			'courselink'  => $courseUrl,
		);

		$this->addLog(array($message), $messageLanguageKey, $option, $actorId);
	}

	/**
	 * Function used as a trigger after user start a lesson.
	 *
	 * @param   INT  $lessonId  Lesson ID
	 * @param   INT  $attempt   attempt number of the user
	 * @param   INT  $actorId   User who is attempting the lesson
	 *
	 * @return  void
	 *
	 * @since  1.3.1
	 */
	public function onAfterLessonAttemptstarted($lessonId, $attempt, $actorId)
	{
		if (!$this->params->get('logActionForLessonAttemptStart', 1))
		{
			return;
		}

		$db    = $this->db;
		$query = $db->getQuery(true)
				->select($db->quoteName(array('l.id', 'l.course_id', 'c.title')))
				->select($db->quoteName('l.title', 'lesson_title'))
				->from($db->quoteName('#__tjlms_lessons', 'l'))
				->join(
					'INNER', $this->db->quoteName('#__tjlms_courses', 'c') . ' ON ' . $this->db->quoteName('c.id') . ' = ' . $this->db->quoteName('l.course_id')
					)
				->where($db->quoteName('l.id') . '=' . $db->quote($lessonId));

		// Reset the query using our newly populated query object.
		$db->setQuery($query);

		// Load the results as a list of stdClass objects
		$element = $db->loadObject();

		$userAgent = $_SERVER['HTTP_USER_AGENT'];
		$isMobile = (stripos($userAgent, 'iPhone') !== false || stripos($userAgent, 'Android') !== false);

		if ($isMobile)
		{
			$messageLanguageKey = 'PLG_ACTIONLOG_TJLMS_ATTEMPT_START_MOBILE';
			$action   = 'MOBILEATTEMPT';
		}
		else
		{
			$messageLanguageKey = 'PLG_ACTIONLOG_TJLMS_ATTEMPT_START';
			$action   = 'ATTEMPT';
		}

		$option   = $this->app->input->getCmd('option');
		$username = Factory::getUser($actorId)->username;

		// Course URL to redirect from stream to course landing page.
		$courseUrl = 'index.php?option=com_tjlms&view=modules&course_id=' . $element->course_id;

		$message = array(
			'action'      => $action,
			'lessonname'  => $element->lesson_title,
			'attempt'     => $attempt,
			'username'    => $username,
			'accountlink' => 'index.php?option=com_users&task=user.edit&id=' . $actorId,
			'coursename'  => $element->title,
			'courselink'  => $courseUrl,
		);

		//$this->addLog(array($message), $messageLanguageKey, $option, $actorId);
	}

	/**
	 * Function used as a trigger after user finish a attempt for a lesson.
	 *
	 * @param   INT  $lessonId      Lesson ID
	 * @param   INT  $attempt       attempt number of the user
	 * @param   INT  $actorId       User who is attempting the lesson
	 * @param   INT  $lessonFormat  Format of the lesson
	 *
	 * @return  void
	 *
	 * @since  1.3.1
	 */
	public function onAfterLessonAttemptEnd($lessonId, $attempt, $actorId, $lessonFormat)
	{
		if (!$this->params->get('logActionForLessonAttemptEnd', 1))
		{
			return;
		}

		$db    = $this->db;
		$query = $db->getQuery(true)
				->select($db->quoteName(array('l.id', 'l.course_id', 'c.title')))
				->select($db->quoteName('l.title', 'lesson_title'))
				->from($db->quoteName('#__tjlms_lessons', 'l'))
				->join(
					'INNER', $this->db->quoteName('#__tjlms_courses', 'c') . ' ON ' . $this->db->quoteName('c.id') . ' = ' . $this->db->quoteName('l.course_id')
					)
				->where($db->quoteName('l.id') . '=' . $db->quote($lessonId));

		// Reset the query using our newly populated query object.
		$db->setQuery($query);

		// Load the results as a list of stdClass objects
		$element = $db->loadObject();

		$action   = 'ATTEMPT_END';
		$option   = $this->app->input->getCmd('option');
		$username = Factory::getUser($actorId)->username;

		// Course URL to redirect from stream to course landing page.
		$courseUrl = 'index.php?option=com_tjlms&view=modules&course_id=' . $element->course_id;

		$messageLanguageKey = 'PLG_ACTIONLOG_TJLMS_ATTEMPT_END';

		$message = array(
			'action'      => $action,
			'lessonname'  => $element->lesson_title,
			'attempt'     => $attempt,
			'username'    => $username,
			'accountlink' => 'index.php?option=com_users&task=user.edit&id=' . $actorId,
			'coursename'  => $element->title,
			'courselink'  => $courseUrl,
		);

		$this->addLog(array($message), $messageLanguageKey, $option, $actorId);
	}

	/**
	 * Added by Deepali Function used as a trigger after user send a assignment for course successfully.
	 *
	 * @param   INT  $todoId      Todo table Id
	 * @param   INT  $to          User to whom recommended
	 * @param   INT  $from        User who recommend
	 * @param   INT  $params      Course which is recommended
	 * @param   INT  $notifyUser  notifyUser notifyUser
	 *
	 * @return  void
	 *
	 * @since  1.3.1
	 */
	public function onAfterAssignment($todoId, $to, $from, $params, $notifyUser = 0)
	{
		if (!$this->params->get('logActionForCourseAssignment', 1))
		{
			return;
		}

		if ($params['element'] == 'com_tjlms.course')
		{
			$option = $this->app->input->getCmd('option');
			$action = 'COURSE_ASSIGNMENT';

			// Course URL to redirect from stream to course landing page.
			$courseUrl = 'index.php?option=com_tjlms&view=modules&course_id=' . $params['element_id'];

			$message                   = array();
			$message['action']         = $action;
			$message['coursename']     = $params['element_title'];
			$message['courselink']     = $courseUrl;
			$message['assignedbyname'] = Factory::getUser($from)->username;
			$message['assignedbylink'] = 'index.php?option=com_users&task=user.edit&id=' . $from;
			$message['assignedtoname'] = Factory::getUser($to)->username;
			$message['assignedtolink'] = 'index.php?option=com_users&task=user.edit&id=' . $to;
			$messageLanguageKey        = 'PLG_ACTIONLOG_TJLMS_ASSIGNENROLL';

			$this->addLog(array($message), $messageLanguageKey, $option, $from);
		}
	}

	/**
	 * On after deleting lesson attempt data logging method
	 *
	 * Method is called after lesson attempt data is deleted from  the database.
	 *
	 * @param   object  $attemptData  Holds the lesson attempt data.
	 *
	 * @return  void
	 *
	 * @since   1.3.31
	 */
	public function onAfterLessonAttemptDelete($attemptData)
	{
		if (!$this->params->get('logActionForLessonAttemptDelete', 1))
		{
			return;
		}

		$context    = Factory::getApplication()->input->get('option');
		$lessonInfo = TjLms::Lesson($attemptData->lesson_id);
		$courseInfo = TjLms::Course($lessonInfo->course_id);

		// Course URL to redirect from stream to course landing page.
		$courseUrl = 'index.php?option=com_tjlms&view=modules&course_id=' . $lessonInfo->course_id;

		$user               = Factory::getUser();
		$messageLanguageKey = 'PLG_ACTIONLOGS_TJLMS_LESSON_ATTEMPT_DELETED';
		$action             = 'delete';
		$attendeeUser       = Factory::getUser($attemptData->user_id);

		$message = array(
			'action'       => $action,
			'type'         => 'PLG_ACTIONLOGS_TJLMS_LESSON_TYPE_ATTEMPT',
			'attempt'      => $attemptData->attempt,
			'lessonname'   => $lessonInfo->title,
			'userid'       => $user->id,
			'username'     => $user->username,
			'accountlink'  => 'index.php?option=com_users&task=user.edit&id=' . $user->id,
			'coursename'   => $courseInfo->title,
			'courselink'   => $courseUrl,
			'attendeename' => $attendeeUser->username,
			'attendeelink' => 'index.php?option=com_users&task=user.edit&id=' . $attendeeUser->id,
		);

		$this->addLog(array($message), $messageLanguageKey, $context, $user->id);
	}

	/**
	 * On after lesson deleted logging method.
	 *
	 * Called when a lesson is deleted (admin single/bulk or from course). Two call signatures:
	 * - (context, table): Admin delete – table is the lesson JTable with id, title, course_id.
	 * - (courseId, lessonIds, mediaIds): Bulk delete from course – lessons already removed from DB.
	 *
	 * @param   mixed  $arg1  Context (string) or courseId (int).
	 * @param   mixed  $arg2  Lesson table object or array of lesson IDs.
	 * @param   mixed  $arg3  Optional. Array of media IDs (bulk delete only).
	 *
	 * @return  void
	 *
	 * @since   1.3.41
	 */
	public function onAfterLessonDelete($arg1, $arg2 = null, $arg3 = null)
	{
		if (!$this->params->get('logActionForLessonDelete', 1))
		{
			return;
		}

		$user    = Factory::getUser();
		$context = 'com_tjlms';

		// Admin path: (context, table) – table has id, title, course_id
		if (is_string($arg1) && is_object($arg2) && isset($arg2->id) && isset($arg2->course_id))
		{
			$table = $arg2;
			$courseUrl = 'index.php?option=com_tjlms&view=modules&course_id=' . (int) $table->course_id;
			$courseTitle = '';
			try
			{
				$courseInfo = TjLms::Course((int) $table->course_id);
				$courseTitle = $courseInfo ? $courseInfo->title : '';
			}
			catch (Exception $e)
			{
				$courseTitle = '';
			}

			$message = array(
				'id'          => (int) $table->id,
				'action'      => 'delete',
				'type'        => 'PLG_ACTIONLOG_TJLMS_LESSON_TYPE',
				'lessonname'  => $table->title,
				'lessonid'    => (int) $table->id,
				'courseid'    => (int) $table->course_id,
				'coursename'  => $courseTitle,
				'courselink'  => $courseUrl,
				'userid'      => $user->id,
				'username'    => $user->username,
				'accountlink' => 'index.php?option=com_users&task=user.edit&id=' . $user->id,
			);

			$this->addLog(array($message), 'PLG_ACTIONLOG_TJLMS_LESSON_DELETED', $context, $user->id);

			return;
		}
	}

	/**
	 * On after course deleted logging method.
	 *
	 * Called with course data (id + title) from model delete() before row is removed – same pattern as JTicketing jTOnAfterEventDelete($data).
	 *
	 * @param   object  $data  Course data: ->id, ->title (plain text, no link – course is deleted).
	 *
	 * @return  void
	 *
	 * @since   1.3.41
	 */
	public function onAfterCourseDelete($data)
	{
		if (!$this->params->get('logActionForCourseDelete', 1))
		{
			return;
		}

		// Support both object (from model delete) and array (legacy)
		$id = is_object($data) ? (int) $data->id : (int) @$data['id'];
		$title = is_object($data) ? (string) @$data->title : (string) @$data['title'];
		if ($id <= 0)
		{
			return;
		}

		$user = Factory::getUser();
		$message = array(
			'action'      => 'delete',
			'type'        => 'PLG_ACTIONLOG_TJLMS_COURSE_TYPE',
			'id'          => $id,
			'title'       => $title,
			'courseid'    => $id,
			'coursename'  => $title,
			'userid'      => $user->id,
			'username'    => $user->username,
			'accountlink' => 'index.php?option=com_users&task=user.edit&id=' . $user->id,
		);

		$this->addLog(array($message), 'PLG_ACTIONLOG_TJLMS_COURSE_DELETED', 'com_tjlms', $user->id);
	}

	/**
	 * On course state change (publish / unpublish / archive / trash) – same pattern as JTicketing jTOnAfterEventChangeState.
	 *
	 * @param   string   $context  Context e.g. com_tjlms.course
	 * @param   array    $pks      Course IDs
	 * @param   integer  $value    State: 0=unpublish, 1=publish, 2=archive, -2=trash
	 * @return  void
	 *
	 * @since   1.3.41
	 */
	public function onContentChangeState($context, $pks, $value)
	{
		if (!$this->params->get('logActionForCourseChangeState', 1))
		{
			return;
		}

		if ($context !== 'com_tjlms.course')
		{
			return;
		}

		$pks = (array) $pks;
		$user = Factory::getUser();
		$contextOption = 'com_tjlms';

		\JTable::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_tjlms/tables');
		$table = \JTable::getInstance('Course', 'TjlmsTable', array());

		switch ((int) $value)
		{
			case 0:
				$messageLanguageKey = 'PLG_ACTIONLOG_TJLMS_COURSE_UNPUBLISHED';
				$action = 'unpublish';
				break;
			case 1:
				$messageLanguageKey = 'PLG_ACTIONLOG_TJLMS_COURSE_PUBLISHED';
				$action = 'publish';
				break;
			case 2:
				$messageLanguageKey = 'PLG_ACTIONLOG_TJLMS_COURSE_ARCHIVED';
				$action = 'archive';
				break;
			case -2:
				$messageLanguageKey = 'PLG_ACTIONLOG_TJLMS_COURSE_TRASHED';
				$action = 'trash';
				break;
			default:
				$messageLanguageKey = '';
				$action = '';
				break;
		}

		if ($messageLanguageKey === '')
		{
			return;
		}

		foreach ($pks as $pk)
		{
			$pk = (int) $pk;
			if ($pk <= 0)
			{
				continue;
			}

			if (!$table->load($pk))
			{
				continue;
			}

			$title = isset($table->title) ? $table->title : '';
			$message = array(
				'action'      => $action,
				'type'        => 'PLG_ACTIONLOG_TJLMS_COURSE_TYPE',
				'id'          => $table->id,
				'title'       => $title,
				'itemlink'    => 'index.php?option=com_tjlms&view=course&layout=edit&id=' . $table->id,
				'userid'      => $user->id,
				'username'    => $user->username,
				'accountlink' => 'index.php?option=com_users&task=user.edit&id=' . $user->id,
			);

			$this->addLog(array($message), $messageLanguageKey, $contextOption, $user->id);
		}
	}

	/**
	 * On after updating lesson attempt score logging method
	 *
	 * Method is called after lesson attempt score is updated from  the database.
	 *
	 * @param   array  $attemptData  Holds the lesson attempt data.
	 *
	 * @return  void
	 *
	 * @since   1.3.31
	 */
	public function onAfterLessonAttemptScoreUpdate($attemptData)
	{
		if (!$this->params->get('logActionForLessonAttemptScoreUpdate', 1))
		{
			return;
		}

		$context    = Factory::getApplication()->input->get('option');
		$lessonInfo = TjLms::Lesson($attemptData['lesson_id']);
		$courseInfo = TjLms::Course($lessonInfo->course_id);

		// Course URL to redirect from stream to course landing page.
		$courseUrl = 'index.php?option=com_tjlms&view=modules&course_id=' . $lessonInfo->course_id;

		$user               = Factory::getUser();
		$messageLanguageKey = 'PLG_ACTIONLOGS_TJLMS_LESSON_ATTEMPT_SCORE_UPDATED';
		$action             = 'update';
		$attendeeUser       = Factory::getUser($attemptData['user_id']);

		$message = array(
			'action'        => $action,
			'type'          => 'PLG_ACTIONLOGS_TJLMS_LESSON_TYPE_ATTEMPT',
			'attempt'       => $attemptData['attempt'],
			'lessonname'    => $lessonInfo->title,
			'userid'        => $user->id,
			'username'      => $user->username,
			'accountlink'   => 'index.php?option=com_users&task=user.edit&id=' . $user->id,
			'coursename'    => $courseInfo->title,
			'courselink'    => $courseUrl,
			'attendeename'  => $attendeeUser->username,
			'attendeelink'  => 'index.php?option=com_users&task=user.edit&id=' . $attendeeUser->id,
			'previousscore' => $attemptData['previous_score'],
			'latestscore'   => $attemptData['score'],
		);

		$this->addLog(array($message), $messageLanguageKey, $context, $user->id);
	}

	/**
	 * On after changing lesson attempt status logging method
	 *
	 * Method is called after lesson attempt status is changed from  the database.
	 *
	 * @param   array  $attemptData  Holds the lesson attempt data.
	 *
	 * @return  void
	 *
	 * @since   1.3.31
	 */
	public function onAfterLessonAttemptStatusChange($attemptData)
	{
		if (!$this->params->get('logActionForLessonAttemptStatusChange', 1))
		{
			return;
		}

		$context    = Factory::getApplication()->input->get('option');
		$lessonInfo = TjLms::Lesson($attemptData['lesson_id']);
		$courseInfo = TjLms::Course($lessonInfo->course_id);

		// Course URL to redirect from stream to course landing page.
		$courseUrl = 'index.php?option=com_tjlms&view=modules&course_id=' . $lessonInfo->course_id;

		$user               = Factory::getUser();
		$messageLanguageKey = 'PLG_ACTIONLOGS_TJLMS_LESSON_ATTEMPT_STATUS_CHANGED';
		$action             = 'statusChanged';
		$attendeeUser       = Factory::getUser($attemptData['user_id']);

		$message = array(
			'action'         => $action,
			'type'           => 'PLG_ACTIONLOGS_TJLMS_LESSON_TYPE_ATTEMPT',
			'attempt'        => $attemptData['attempt'],
			'lessonname'     => $lessonInfo->title,
			'userid'         => $user->id,
			'username'       => $user->username,
			'accountlink'    => 'index.php?option=com_users&task=user.edit&id=' . $user->id,
			'coursename'     => $courseInfo->title,
			'courselink'     => $courseUrl,
			'attendeename'   => $attendeeUser->username,
			'attendeelink'   => 'index.php?option=com_users&task=user.edit&id=' . $attendeeUser->id,
			'previousstatus' => $attemptData['previous_lesson_status'],
			'lateststatus'   => $attemptData['lesson_status'],
		);

		$this->addLog(array($message), $messageLanguageKey, $context, $user->id);
	}
}
