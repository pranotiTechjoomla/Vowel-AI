<?php
/**
 * @package     Shika
 * @subpackage  com_tjlms
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 *
 * AI Scorm controller - one-click creation of a Structured Lesson SCORM lesson from a fixed
 * placeholder package (media/com_tjlms/AIScorm/Archive.zip), for a real module (unlike the
 * mod_id=0 AI Lessons tab). No AI generation logic exists yet - the Knowledge Artefact selection
 * is scaffolding for a future generation step (stored in params.ai_ka_ids), not used yet.
 */

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Filesystem\Folder;

/**
 * AI Scorm controller.
 *
 * @since  5.0.7
 */
class TjlmsControllerAiscorm extends FormController
{
	/**
	 * Ajax task: create a Structured Lesson SCORM lesson, sourced from the fixed placeholder
	 * package, in one click (title + Knowledge Artefact selection only).
	 *
	 * @return  void
	 *
	 * @since  5.0.7
	 */
	public function create()
	{
		header('Cache-Control: no-cache, must-revalidate');
		header('Content-type: application/json');

		$ret = array('success' => false, 'message' => '');

		if (!$this->isAiEnabled())
		{
			$ret['message'] = Text::_('COM_TJLMS_KA_AI_DISABLED');
			echo json_encode($ret);
			jexit();
		}

		if (!$this->isAuthorised())
		{
			$ret['message'] = Text::_('JERROR_ALERTNOAUTHOR');
			echo json_encode($ret);
			jexit();
		}

		$input    = Factory::getApplication()->input;
		$courseId = $input->getInt('course_id', 0);
		$modId    = $input->getInt('mod_id', 0);
		$title    = trim((string) $input->post->get('title', '', 'STRING'));
		$kaIds    = array_filter(array_map('intval', (array) $input->post->get('ka_ids', array(), 'ARRAY')));

		if (!$courseId || !$modId || $title === '')
		{
			$ret['message'] = Text::_('COM_TJLMS_AILESSON_INVALID_REQUEST');
			echo json_encode($ret);
			jexit();
		}

		$zipPath = JPATH_SITE . '/media/com_tjlms/AIScorm/Archive.zip';

		if (!is_file($zipPath))
		{
			$ret['message'] = Text::_('COM_TJLMS_AISCORM_PACKAGE_MISSING');
			echo json_encode($ret);
			jexit();
		}

		$userId = Factory::getUser()->id;

		BaseDatabaseModel::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_tjlms/models');
		$lessonModel = BaseDatabaseModel::getInstance('Lesson', 'TjlmsModel');

		$basicData = array(
			'id'                   => 0,
			'created_by'           => $userId,
			'title'                => $title,
			'alias'                => '',
			'catid'                => 0,
			'course_id'            => $courseId,
			'mod_id'               => $modId,
			'short_desc'           => $title,
			'description'          => $title,
			'start_date'           => '',
			'end_date'             => '',
			'image'                => array('name' => '', 'type' => '', 'tmp_name' => '', 'error' => 4, 'size' => 0),
			'no_of_attempts'       => 0,
			'attempts_grade'       => 0,
			'consider_marks'       => 1,
			'ideal_time'           => 0,
			'ideal_time_config'    => 0,
			'state'                => 1,
			'in_lib'               => 0,
			'format'               => 'aiscorm',
			'params'               => array(
				'ai_generated'   => 1,
				'ai_lesson_type' => 'aiscorm',
				'ai_ka_ids'      => array_values($kaIds),
				'ai_created_on'  => Factory::getDate()->toSql(),
			),
			'eligibility_criteria' => '',
		);

		$lessonId = $lessonModel->save($basicData);

		if (empty($lessonId))
		{
			$ret['message'] = Text::_('COM_TJLMS_AILESSON_CREATE_FAILED');
			echo json_encode($ret);
			jexit();
		}

		BaseDatabaseModel::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_tjlms/models');
		$mediaModel = BaseDatabaseModel::getInstance('Media', 'TjlmsModel');

		$mediaData = array(
			'id'             => 0,
			'source'         => 'Archive.zip',
			'org_filename'   => 'Archive.zip',
			'format'         => 'aiscorm',
			'sub_format'     => 'aiscorm.upload',
			'params'         => '',
			'path'           => $mediaModel->getuploadFolder(array('mediaformat' => 'aiscorm')),
			'created_by'     => $userId,
			'saved_filename' => '',
			'storage'        => 'local',
		);

		if (!$mediaModel->save($mediaData))
		{
			$ret['message'] = Text::_('COM_TJLMS_AILESSON_CREATE_FAILED');
			echo json_encode($ret);
			jexit();
		}

		$mediaId = $mediaModel->getState($mediaModel->getName() . '.id.new');

		Table::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_tjlms/tables');
		$lessonTable = Table::getInstance('Lesson', 'TjlmsTable', array('dbo', Factory::getDbo()));
		$lessonTable->load($lessonId);
		$lessonTable->media_id = (int) $mediaId;
		$lessonTable->store();

		// Extract the placeholder package - same call plugins/tjscorm/nativescorm's
		// onUpload_filesOnnativescorm() itself makes, invoked directly (no plugin/event involved).
		jimport('joomla.filesystem.folder');
		jimport('joomla.filesystem.file');
		jimport('techjoomla.common');

		$extractDir = JPATH_SITE . '/media/com_tjlms/lessons/' . $lessonId . '/Archive';

		if (Folder::exists($extractDir))
		{
			Folder::delete($extractDir);
		}

		$extractor = new TechjoomlaCommon;

		if (!$extractor->extractCourse($extractDir, $zipPath))
		{
			$ret['message'] = Text::_('COM_TJLMS_AISCORM_EXTRACT_FAILED');
			echo json_encode($ret);
			jexit();
		}

		// Build/insert the #__tjlms_scorm row directly, then parse imsmanifest.xml via the same
		// shared library nativescorm's onparsenativescormFormat() calls - no dependency on the
		// native plugin object itself.
		$db = Factory::getDbo();

		$scormRow                = new stdClass;
		$scormRow->lesson_id     = $lessonId;
		$scormRow->package       = 'Archive.zip';
		$scormRow->storage       = 'local';
		$scormRow->scormtype     = 'aiscorm';
		$scormRow->version       = '';
		$scormRow->grademethod   = '0';
		$scormRow->passing_score = '0';
		$scormRow->entry         = '0';
		$scormRow->launch        = '0';

		$db->insertObject('#__tjlms_scorm', $scormRow);
		$scormId = $db->insertid();

		$libPath = JPATH_SITE . '/plugins/tjscorm/nativescorm/nativescorm/lib/scormlib.php';

		if (is_file($libPath))
		{
			require_once $libPath;
			$scormLib = new tjlmsscormlib;

			$scormData            = new stdClass;
			$scormData->lesson_id = $lessonId;
			$scormData->id        = $scormId;

			$scormLib->scorm_parse($scormData, 'Archive');
		}

		$ret['success'] = true;
		$ret['message'] = Text::_('COM_TJLMS_AILESSON_CREATE_SUCCESS');

		echo json_encode($ret);
		jexit();
	}

	/**
	 * Whether the current user may create AI Scorm lessons.
	 *
	 * @return  bool
	 *
	 * @since  5.0.7
	 */
	private function isAuthorised()
	{
		$user = Factory::getUser();

		return $user->authorise('core.create', 'com_tjlms') || $user->authorise('core.admin', 'com_tjlms');
	}

	/**
	 * Whether AI features are enabled globally.
	 *
	 * @return  bool
	 *
	 * @since  5.0.7
	 */
	private function isAiEnabled()
	{
		$tjlmsparams = ComponentHelper::getParams('com_tjlms');

		return (bool) $tjlmsparams->get('enable_ai', '0', 'INT');
	}
}
