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

use Joomla\CMS\MVC\Controller\FormController;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Component\ComponentHelper;

/**
 * AI Lesson controller.
 *
 * @since  5.0.3
 */
class TjlmsControllerAilesson extends FormController
{
	/**
	 * Ajax task: generate an AI lesson content preview from the selected Knowledge
	 * Artefact(s). Does not write to the database.
	 *
	 * @return  void
	 *
	 * @since  5.0.3
	 */
	public function generate()
	{
		header('Cache-Control: no-cache, must-revalidate');
		header('Content-type: application/json');

		$ret = array('success' => false, 'title' => '', 'html' => '', 'error' => '');

		if (!$this->isAiEnabled())
		{
			$ret['error'] = Text::_('COM_TJLMS_KA_AI_DISABLED');
			echo json_encode($ret);
			jexit();
		}

		if (!$this->isAuthorised())
		{
			$ret['error'] = Text::_('JERROR_ALERTNOAUTHOR');
			echo json_encode($ret);
			jexit();
		}

		$input               = Factory::getApplication()->input;
		$courseId            = $input->getInt('course_id', 0);
		$lessonType          = $input->getWord('lesson_type', '');
		$kaIds               = $input->post->get('ka_ids', array(), 'ARRAY');
		$generateNotesAssets = (bool) $input->getInt('generate_notes_assets', 0);

		require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/models/ailesson.php';
		$model  = new TjlmsModelAilesson;
		$result = $model->generatePreview($courseId, $lessonType, $kaIds, $generateNotesAssets);

		echo json_encode($result);
		jexit();
	}

	/**
	 * Ajax task: create the real lesson (+ media) from admin-confirmed preview content.
	 *
	 * @return  void
	 *
	 * @since  5.0.3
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

		$input                    = Factory::getApplication()->input;
		$courseId                 = $input->getInt('course_id', 0);
		$lessonType               = $input->getWord('lesson_type', '');
		$title                    = $input->post->get('title', '', 'STRING');
		$html                     = $input->post->get('html', '', 'RAW');
		$kaIds                    = $input->post->get('ka_ids', array(), 'ARRAY');
		$override                 = (bool) $input->getInt('override', 0);
		$completionRule           = $input->getWord('completion_rule', 'exclude');
		$completionRuleLessonIds  = $input->post->get('completion_rule_lesson_ids', array(), 'ARRAY');

		require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/models/ailesson.php';
		$model  = new TjlmsModelAilesson;
		$result = $model->createLesson(
			$courseId,
			$lessonType,
			$title,
			$html,
			$kaIds,
			$override,
			$completionRule,
			$completionRuleLessonIds
		);

		$ret['success'] = $result['success'];
		$ret['message'] = $result['message'];

		if (!empty($result['requires_confirmation']))
		{
			$ret['requires_confirmation'] = true;
		}

		if (!empty($result['item']))
		{
			$ret['item'] = array(
				'id'    => $result['item']->id,
				'title' => $result['item']->title,
				'type'  => $result['item']->ai_lesson_type,
			);
		}

		echo json_encode($ret);
		jexit();
	}

	/**
	 * Whether the current user may create AI lessons.
	 *
	 * @return  bool
	 *
	 * @since  5.0.3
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
	 * @since  5.0.3
	 */
	private function isAiEnabled()
	{
		$tjlmsparams = ComponentHelper::getParams('com_tjlms');

		return (bool) $tjlmsparams->get('enable_ai', '0', 'INT');
	}
}
