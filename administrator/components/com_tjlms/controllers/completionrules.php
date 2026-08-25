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

/**
 * Completion Rule Engine controller.
 *
 * @since  5.0.3
 */
class TjlmsControllerCompletionrules extends FormController
{
	/**
	 * Ajax task: save a new completion rule group.
	 *
	 * @return  void
	 *
	 * @since  5.0.3
	 */
	public function save()
	{
		header('Cache-Control: no-cache, must-revalidate');
		header('Content-type: application/json');

		$ret = array('success' => false, 'message' => '');

		if (!$this->isAuthorised())
		{
			$ret['message'] = Text::_('JERROR_ALERTNOAUTHOR');
			echo json_encode($ret);
			jexit();
		}

		$input     = Factory::getApplication()->input;
		$courseId  = $input->getInt('course_id', 0);
		$groupType = $input->getWord('group_type', 'all');
		$title     = $input->post->get('title', '', 'STRING');
		$lessonIds = $input->post->get('lesson_ids', array(), 'ARRAY');

		require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/models/completionrules.php';
		$model  = new TjlmsModelCompletionrules;
		$result = $model->saveGroup($courseId, $groupType, $lessonIds, $title);

		echo json_encode($result);
		jexit();
	}

	/**
	 * Ajax task: delete a completion rule group.
	 *
	 * @return  void
	 *
	 * @since  5.0.3
	 */
	public function delete()
	{
		header('Cache-Control: no-cache, must-revalidate');
		header('Content-type: application/json');

		$ret = array('success' => false, 'message' => '');

		if (!$this->isAuthorised())
		{
			$ret['message'] = Text::_('JERROR_ALERTNOAUTHOR');
			echo json_encode($ret);
			jexit();
		}

		$input    = Factory::getApplication()->input;
		$groupId  = $input->getInt('id', 0);
		$courseId = $input->getInt('course_id', 0);

		require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/models/completionrules.php';
		$model  = new TjlmsModelCompletionrules;
		$result = $model->deleteGroup($groupId, $courseId);

		echo json_encode($result);
		jexit();
	}

	/**
	 * Ajax task: compute and return the live (on-demand) rule-based completion status of every
	 * enrolled learner for a course. No background plugin or cached table involved - this is
	 * evaluated fresh on every call.
	 *
	 * @return  void
	 *
	 * @since  5.0.4
	 */
	public function status()
	{
		header('Cache-Control: no-cache, must-revalidate');
		header('Content-type: application/json');

		$ret = array('success' => false, 'message' => '', 'items' => array());

		if (!$this->isAuthorised())
		{
			$ret['message'] = Text::_('JERROR_ALERTNOAUTHOR');
			echo json_encode($ret);
			jexit();
		}

		$input    = Factory::getApplication()->input;
		$courseId = $input->getInt('course_id', 0);

		require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/models/completionrules.php';
		$model = new TjlmsModelCompletionrules;
		$items = $model->getLiveStatusForCourse($courseId);

		$ret['success'] = true;
		$ret['items']   = $items;

		echo json_encode($ret);
		jexit();
	}

	/**
	 * Whether the current user may manage completion rules.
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
}
