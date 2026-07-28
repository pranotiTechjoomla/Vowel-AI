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

use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Session\Session;
use Joomla\Utilities\ArrayHelper;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\Plugin\PluginHelper;


/**
 * Course controller class.
 *
 * @since  1.0.0
 */
class TjlmsControllerCourse extends FormController
{
	/**
	 * Constructor.
	 *
	 * @see     JControllerLegacy
	 *
	 * @since   1.0.0
	 *
	 * @throws  Exception
	 */
	public function __construct()
	{
		parent::__construct();

		$this->view_list = 'courses';
		$this->text_prefix = 'COM_TJLMS_COURSE';
	}

	/**
	 * Method to save course information
	 *
	 * @param   string  $key     TO ADD
	 * @param   string  $urlVar  TO ADD
	 *
	 * @return    void
	 *
	 * @since    1.6
	 */
	public function save($key = null, $urlVar = null)
	{
		// Check for request forgeries.
		Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));

		// Initialise variables.
		$app     = Factory::getApplication();
		$input   = $app->input;
		$model   = $this->getModel('Course', 'TjlmsModel');
		$table   = $model->getTable();
		$task    = $input->get('task');
		$checkin = property_exists($table, $table->getColumnAlias('checked_out'));

		// Get the user data.
		$data = $app->input->get('jform', array(), 'array');
		$courseTitle = $data['course_title'];

		$lessonData = array();

		$lessonTitles = array();
		$lessonTitles = array_merge($lessonTitles, explode(",", $data['lesson_title'][0]));

		$selectedVideos = array();
		$selectedVideos = array_merge($selectedVideos, explode(",", $data['selected_videos'][0]));

		foreach ($lessonTitles as $key => $title)
		{
			if (isset($selectedVideos[$key])) {
				$lessonData[] = array(
					'lesson_title' => $title,
					'video_id' => $selectedVideos[$key]
				);
			}
		}

		if(!empty($data['course_title']))
		{
			$data = array(
				'id' => 0,
				'created_by' => 0,
				'title' => $data['course_title'],
				'alias' => '',
				'catid' => $data['course_category_id'],
				'short_desc' => $data['course_description'],
				'description' => '',
				'image' => '',
				'state' => 1,
				'featured' => 0,
				'start_date' => Factory::getDate()->toSql(),
				'metakey' => '',
				'metadesc' => '',
				'access' => 2,
				'certificate_term' => 0,
				'certificate_id' => '',
				'expiry' => 0,
				'esbadges' => '',
				'group_id' => '',
				'type' => 0,
				'selected_videos' => $data['selected_videos'],
				'subsplans' => array(
					'subsplans0' => array(
						'id' => '',
						'title' => '',
						'duration' => 0,
						'time_measure' => 'day',
						'price' => ''
					)
				)
			);
		}

		$image = $input->post->files->get('jform', array(), 'array');

		if ($task !== 'save2copy' && !empty($image['image']['name']))
		{
			$data['image'] = $image;
		}

		// Validate the posted data.
		$form = $model->getForm();

		if (!$form)
		{
			/** @scrutinizer ignore-deprecated */ 
			$app->enqueueMessage($model->getError(), 'warning');
            $app->setHeader('status', 500, true);

			return false;
		}

		// Validate the posted data.
		$data = $model->validate($form, $data);

		// Validate extra data.
		$extraValidate = $model->validateExtra($data);

		// Check for errors.
		if ($data === false || $extraValidate === false)
		{
			// Get the validation messages.
			$errors = $model->getErrors();

			// Push up to three validation messages out to the user.
			for ($i = 0, $n = count($errors); $i < $n && $i < 3; $i++)
			{
				if ($errors[$i] instanceof Exception)
				{
					$app->enqueueMessage($errors[$i]->getMessage(), 'warning');
				}
				else
				{
					$app->enqueueMessage($errors[$i], 'warning');
				}
			}

			// Save the data in the session.
			// Tweak.
			$app->setUserState('com_tjlms.edit.course.data', $data);

			// Tweak *important
			$app->setUserState('com_tjlms.edit.course.id', $data['id']);

			// Redirect back to the edit screen.
			$id = (int) $app->getUserState('com_tjlms.edit.course.id');
			$this->setRedirect(Route::_('index.php?option=com_tjlms&view=course&layout=edit&id=' . $id, false));

			return false;
		}

		// Determine the name of the primary key for the data.
		if (empty($key))
		{
			$key = $table->getKeyName();
		}

		// To avoid data collisions the urlVar may be different from the primary key.
		if (empty($urlVar))
		{
			$urlVar = $key;
		}

		$recordId = $input->getInt($urlVar);

		// Populate the row id from the session.
		$data[$key] = $recordId;

		// The save2copy task needs to be handled slightly differently.
		if ($task === 'save2copy')
		{
			// Check-in the original row.
			if ($checkin && $model->checkin($data[$key]) === false)
			{
				// Check-in failed. Go back to the item and display a notice.
				$this->setError(Text::sprintf('JLIB_APPLICATION_ERROR_CHECKIN_FAILED', $model->getError()));
				$this->setMessage($this->getError(), 'error');

				$this->setRedirect(
					Route::_(
						'index.php?option=com_tjlms&view=course' . $this->getRedirectToItemAppend($recordId, $urlVar), false
					)
				);

				return false;
			}

			// Reset the ID, the multilingual associations and then treat the request as for Apply.
			$data[$key] = 0;
			$data['associations'] = array();
		}

		/* Attempt to save the data.
		$return = $model->save($data);
		Tweaked. */
		$return = $model->save($data);

		// Check for errors.
		if ($return === false)
		{
			/* Save the data in the session.
			$app->setUserState('com_tjlms.edit.event.data', $data);
			Tweak.*/
			$app->setUserState('com_tjlms.edit.course.data', $data);

			/* Tweak *important.
			$app->setUserState('com_tjlms.edit.event.id', $all_jform_data['id']);*/

			// Redirect back to the edit screen.
			$id = (int) $app->getUserState('com_tjlms.edit.course.id');
			$this->setMessage(Text::sprintf('COM_TJLMS_COURSE_ERROR_MSG_SAVE', $model->getError()), 'warning');
			$this->setRedirect(Route::_('index.php?option=com_tjlms&view=course&layout=edit&id=' . $id, false));

			return false;
		}

		$msg     = Text::_('COM_TJLMS_COURSE_CREATED_SUCCESSFULLY');
		$msgCopy = Text::_('COM_TJLMS_COURSE_COPIED_SUCCESSFULLY');

		$id = $input->get('id');

		if (empty($id))
		{
			$id = $return;
		}

		if ($task == 'apply')
		{
			// Set the record data in the session.
			$this->holdEditId('com_tjlms.edit.course', $id);
			$app->setUserState('com_tjlms.edit.course.data', null);

			$redirect = Route::_('index.php?option=com_tjlms&&view=course&layout=edit&id=' . $id, false);
			$app->enqueueMessage($msg, 'success');
			$app->redirect($redirect);

		}

		if ($task == 'save2new')
		{
			// Clear the id and data from the session.
			$this->releaseEditId('com_tjlms.edit.course', $id);
			$app->setUserState('com_tjlms.edit.course.data', null);

			$redirect = Route::_('index.php?option=com_tjlms&&view=course&layout=edit', false);
			$app->enqueueMessage($msg, 'success');
			$app->redirect($redirect);

		}

		if ($task == 'save2copy')
		{
			$redirect = Route::_('index.php?option=com_tjlms&&view=course&layout=edit&id=' . $return, false);
			$app->enqueueMessage($msgCopy, 'success');
			$app->redirect($redirect);

		}

		// Clear the profile id from the session.
		$app->setUserState('com_tjlms.edit.course.id', null);

		// Check in the profile.
		if ($return)
		{
			$model->checkin($return);
		}

		$courseModules = $this->getCourseModules($id);

		if (!empty($lessonData[0]['lesson_title']))
		{
			BaseDatabaseModel::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_tjlms/models');
			$lessonModel = BaseDatabaseModel::getInstance('Lesson', 'TjlmsModel');

			foreach ($lessonData as $key => $lesson)
			{
				$basicData = array(
					'id' => 0,
					'created_by' => 0,
					'title' => $lesson['lesson_title'],
					'alias' => '',
					'catid' => 11,
					'course_id' => $id,
					'mod_id' => $courseModules,
					'short_desc' => $lesson['lesson_title'],
					'description' => $lesson['lesson_title'],
					'start_date' => '',
					'end_date' => '',
					'image' => array(
						'name' => '',
						'type' => '',
						'tmp_name' => '',
						'error' => 4,
						'size' => 0
					),
					'no_of_attempts' => 0,
					'attempts_grade' => 0,
					'consider_marks' => 1,
					'ideal_time' => 0,
					'ideal_time_config' => 0,
					'state' => 1,
					'in_lib' => 0,
					'format' => 'video',
					'params' => array(
						'lesson_layout' => ''
					),
					'eligibility_criteria' => ''
				);

				$lessonId = $lessonModel->save($basicData);

				$formatData = array(
					'subformat' => 'youtube',
					'vimeo' => array(
						'subformatoption' => 'url',
						'url' => ''
					),
					'youtube' => array(
						'subformatoption' => 'url',
						'url' => 'http://www.youtube.com/watch?v=' . $lesson['video_id'],
					),
					'format' => 'video',
					'media_id' => '',
					'id' => $lessonId,
					'form_id' => '62_0'
				);

				$media_id = $lessonModel->updateformat($formatData);
			}

			$app->input->set('course_id', $id, 'int');
			$app->input->set('course_title', $courseTitle, 'string');

			$courseId = $app->input->get('course_id', 0, 'int');
			$courseTitleNew = $app->input->get('course_title', '', 'string');
			$redirect = Route::_('index.php?course_id=' . $courseId . '&course_title=' . $courseTitleNew, false);
			$app->enqueueMessage($msg, 'success');
			$app->redirect($redirect);
		}


		// Redirect to the list screen.
		$redirect = Route::_('index.php?option=com_tjlms&view=courses', false);
		$app->enqueueMessage($msg, 'success');
		$app->redirect($redirect);

		// Flush the data from the session.
		$app->setUserState('com_tjlms.edit.course.data', null);
	}

	/**
	 * Method override to check if you can add a new record.
	 *
	 * @param   array  $data  An array of input data.
	 *
	 * @return  boolean
	 *
	 * @since   1.6
	 */
	protected function allowAdd($data = array())
	{
		$user       = Factory::getUser();
		$categoryId = ArrayHelper::getValue($data, 'catid', $this->input->getInt('catid'), 'int');
		$allow      = null;

		if ($categoryId)
		{
			// If the category has been passed in the data or URL check it.
			$allow = $user->authorise('core.create', 'com_tjlms.category.' . $categoryId);
		}

		if ($allow === null)
		{
			// In the absense of better information, revert to the component permissions.
			return parent::allowAdd();
		}
		else
		{
			return $allow;
		}
	}

	/**
	 * Method override to check if you can edit an existing record.
	 *
	 * @param   array   $data  An array of input data.
	 * @param   string  $key   The name of the key for the primary key; default is id.
	 *
	 * @return  boolean
	 *
	 * @since   1.6
	 */
	protected function allowEdit($data = array(), $key = 'id')
	{
		$recordId = (int) isset($data[$key]) ? $data[$key] : 0;
		$user = Factory::getUser();

		// Zero record (id:0), return component edit permission by calling parent controller method
		if (!$recordId)
		{
			return parent::allowEdit($data, $key);
		}

		// Check edit on the record asset (explicit or inherited)
		if ($user->authorise('core.edit', 'com_tjlms.course.' . $recordId))
		{
			return true;
		}

		// Check edit own on the record asset (explicit or inherited)
		if ($user->authorise('core.create', 'com_tjlms.course.' . $recordId))
		{
			// Existing record already has an owner, get it
			$record = $this->getModel()->getItem($recordId);

			if (empty($record))
			{
				return false;
			}

			// Grant if current user is owner of the record
			return $user->get('id') == $record->created_by;
		}

		return false;
	}

	/**
	 * Redirect to manage training material page
	 *
	 * @return    void
	 *
	 * @since    1.1
	 */
	public function managematerial()
	{
		parent::cancel();
		$input = Factory::getApplication()->input;
		$courseid  = $input->get->get('id');
		$url = Route::_('index.php?option=com_tjlms&view=modules&course_id=' . $courseid, false);
		$this->setRedirect($url);
	}

	/**
	 * Method to cancel an edit.
	 *
	 * @param   string  $key  The name of the primary key of the URL variable.
	 *
	 * @return  boolean  True if access level checks pass, false otherwise.
	 *
	 * @since   12.2
	 */
	public function cancel($key = null)
	{
		Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));

		parent::cancel();

		$this->setRedirect(
			Route::_(
				'index.php?option=' . $this->option . '&view=' . $this->view_list
				. $this->getRedirectToListAppend(), false
			)
		);

		return true;
	}

	/**
	 * Method to cancel an edit.
	 *
	 * @param   string  $key  The name of the primary key of the URL variable.
	 *
	 * @return  boolean  True if access level checks pass, false otherwise.
	 *
	 * @since   12.2
	 */
	public function getCourseModules($course_id)
	{
		$db    = Factory::getDBO();
		$query = $db->getQuery(true);
		$query->select('id');
		$query->from($db->quoteName('#__tjlms_modules'));
		$query->where($db->quoteName('course_id') . ' = ' . $db->quote((int) $course_id));
		$query->where($db->quoteName('state') . ' = 1');
		$query->order($db->quoteName('ordering') . ' ASC');
		$db->setQuery($query);
		$module = $db->loadObject();

		return $module->id;
	}

	/**
	 * Method to save mobile lesson information
	 *
	 * @return    void
	 *
	 * @since    1.6
	 */
	public function saveMobileLesson()
	{
		$app     = Factory::getApplication();
		$input   = $app->input;

		$lessonTitle = $input->get('lesson_title', '', 'STRING');
		$htmlContent = $input->get('htmlcontent', '', 'RAW');

		//echo "<pre>";print_r($lessonTitle);
		//echo "\n";print_r($htmlContent);die("rahul testing");

		if (!empty($lessonTitle))
		{
			BaseDatabaseModel::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_tjlms/models');
			$lessonModel = BaseDatabaseModel::getInstance('Lesson', 'TjlmsModel');

			//foreach ($lessonData as $key => $lesson)
			{
				$basicData = array(
					'id' => 0,
					'created_by' => 0,
					'title' => $lessonTitle,
					'alias' => '',
					'catid' => 11,
					'course_id' => 0,
					'mod_id' => 0,
					'short_desc' => $lessonTitle,
					'description' => $lessonTitle,
					'start_date' => '',
					'end_date' => '',
					'image' => array(
						'name' => '',
						'type' => '',
						'tmp_name' => '',
						'error' => 4,
						'size' => 0
					),
					'no_of_attempts' => 0,
					'attempts_grade' => 0,
					'consider_marks' => 1,
					'ideal_time' => 0,
					'ideal_time_config' => 0,
					'state' => 1,
					'in_lib' => 1,
					'format' => 'textmedia',
					'params' => array(
						'lesson_layout' => ''
					),
					'eligibility_criteria' => ''
				);

				// Save lesson and get lesson id
				$lessonId = $lessonModel->save($basicData);

				if (!empty($lessonId))
				{
					// Trigger plugin to save html content for this lesson
					// Prepare content and metadata (can be sourced from request later)
					$mediaId = 0;
					//$htmlContent = $input->get('htmlcontent', '', 'RAW');
					$userId = Factory::getUser()->id;
// 					$htmlContent = '<div class="row clearfix">
// 	<h1>AUTHORING YOUR ONLINE LESSON</h1>
// 	<p>LMS HTML LESSON AUTHORING TOOL IS DESIGNED TO MAKE IT DRAG AND DROP EASY !</p>
// 	<p>You can use the WYSIWYG editor to build your course lesson content.</p>
// </div>
// ';

					PluginHelper::importPlugin('tjtextmedia', 'nativeeditor');
					$results = Factory::getApplication()->triggerEvent('onsaveHtmlContent', array($mediaId, (int) $lessonId, $htmlContent, (int) $userId));

					// Optionally, handle returned media id from plugin if needed
				}
			}
		}
	}

	/**
	 * Method to save mobile lesson audio videourl information
	 *
	 * @return    void
	 *
	 * @since    1.6
	 */
	public function saveAudioMobileLesson()
	{
		$app     = Factory::getApplication();
		$input   = $app->input;

		$lessonTitle = $input->get('lesson_title', '', 'STRING');
		$audioVideourl = $input->get('audiovideourl', '', 'RAW');

		//$lessonTitle = 'Podcast Mobile Test Lessons';
		//$audioVideourl = 'https://ai-vowel.s3.ap-south-1.amazonaws.com/demo2.vowellms/output/podcasts/play-ai-voice.mp3';

		// echo "<pre>";print_r($lessonTitle);
		// echo "\n";print_r($audioVideourl);die("rahul testing");

		if (!empty($lessonTitle))
		{
			BaseDatabaseModel::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_tjlms/models');
			$lessonModel = BaseDatabaseModel::getInstance('Lesson', 'TjlmsModel');

			//foreach ($lessonData as $key => $lesson)
			{
				$basicData = array(
					'id' => 0,
					'created_by' => 0,
					'title' => $lessonTitle,
					'alias' => '',
					'catid' => 11,
					'course_id' => 0,
					'mod_id' => 0,
					'short_desc' => $lessonTitle,
					'description' => $lessonTitle,
					'start_date' => '',
					'end_date' => '',
					'image' => array(
						'name' => '',
						'type' => '',
						'tmp_name' => '',
						'error' => 4,
						'size' => 0
					),
					'no_of_attempts' => 0,
					'attempts_grade' => 0,
					'consider_marks' => 1,
					'ideal_time' => 0,
					'ideal_time_config' => 0,
					'state' => 1,
					'in_lib' => 1,
					'format' => 'video',
					'params' => array(
						'lesson_layout' => ''
					),
					'eligibility_criteria' => ''
				);

				// Save lesson and get lesson id
				$lessonId = $lessonModel->save($basicData);

				if (!empty($lessonId))
				{
					// Trigger plugin to save audio videourl content for this lesson
					// Prepare content and metadata (can be sourced from request later)
					$mediaId = 0;
					$userId = Factory::getUser()->id;

					PluginHelper::importPlugin('tjvideo', 'videourl');
					$results = Factory::getApplication()->triggerEvent('onsaveAudioVideourlContent', array($mediaId, (int) $lessonId, $audioVideourl, (int) $userId));

					return $lessonId;
					// Optionally, handle returned media id from plugin if needed
				}
			}
		}
	}
}
