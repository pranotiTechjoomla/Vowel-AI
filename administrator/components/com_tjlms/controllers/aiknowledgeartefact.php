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
 * AI Knowledge Artefact controller.
 *
 * @since  5.0.1
 */
class TjlmsControllerAiknowledgeartefact extends FormController
{
	/**
	 * Ajax task: store the uploaded/derived raw content and process it into a Knowledge
	 * Artefact synchronously (upload + AI conversion + DB save all within this request).
	 *
	 * @return  void
	 *
	 * @since  5.0.1
	 */
	public function upload()
	{
		header('Cache-Control: no-cache, must-revalidate');
		header('Content-type: application/json');

		$ret = array('success' => false, 'message' => '');

		$tjlmsparams = ComponentHelper::getParams('com_tjlms');

		if (!$tjlmsparams->get('enable_ai', '0', 'INT'))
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

		$input = Factory::getApplication()->input;
		$post  = $input->post;
		$files = $input->files;

		$data = array(
			'course_id'          => $post->get('course_id', 0, 'INT'),
			'source_type'        => $post->get('source_type', '', 'STRING'),
			'title'              => $post->get('title', '', 'STRING'),
			'source_url'         => $post->get('source_url', '', 'STRING'),
			'existing_lesson_id' => $post->get('existing_lesson_id', 0, 'INT'),
			'file'               => $files->get('source_file', null, 'raw'),
		);

		require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/models/aiknowledgeartefact.php';
		$model  = new TjlmsModelAiknowledgeartefact;
		$result = $model->processUpload($data);

		$ret['success'] = $result['success'];
		$ret['message'] = $result['message'];

		if (!empty($result['item']))
		{
			$item        = $result['item'];
			$ret['item'] = array(
				'id'          => $item->id,
				'title'       => $item->title,
				'source_type' => $item->source_type,
				'status'      => $item->status,
				'created_on'  => $item->created_on,
			);
		}

		echo json_encode($ret);
		jexit();
	}

	/**
	 * Ajax task: delete a Knowledge Artefact (DB row + its source and generated .md files).
	 *
	 * @return  void
	 *
	 * @since  5.0.2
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
		$id       = $input->getInt('id', 0);
		$courseId = $input->getInt('course_id', 0);

		require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/models/aiknowledgeartefact.php';
		$model  = new TjlmsModelAiknowledgeartefact;
		$result = $model->deleteItem($id, $courseId);

		$ret['success'] = $result['success'];
		$ret['message'] = $result['message'];

		echo json_encode($ret);
		jexit();
	}

	/**
	 * Ajax task: return the current generated markdown content of a Knowledge Artefact,
	 * so it can be shown in the edit/review dialog.
	 *
	 * @return  void
	 *
	 * @since  5.0.3
	 */
	public function getContent()
	{
		header('Cache-Control: no-cache, must-revalidate');
		header('Content-type: application/json');

		$ret = array('success' => false, 'message' => '', 'title' => '', 'content' => '');

		if (!$this->isAuthorised())
		{
			$ret['message'] = Text::_('JERROR_ALERTNOAUTHOR');
			echo json_encode($ret);
			jexit();
		}

		$input    = Factory::getApplication()->input;
		$id       = $input->getInt('id', 0);
		$courseId = $input->getInt('course_id', 0);

		require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/models/aiknowledgeartefact.php';
		$model  = new TjlmsModelAiknowledgeartefact;
		$result = $model->getItemContent($id, $courseId);

		echo json_encode($result);
		jexit();
	}

	/**
	 * Ajax task: save edits made to a Knowledge Artefact's markdown, both to the .md file
	 * on the filesystem and to the DB row, so an admin can audit/correct the AI output.
	 *
	 * @return  void
	 *
	 * @since  5.0.3
	 */
	public function updateContent()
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
		$id       = $input->getInt('id', 0);
		$courseId = $input->getInt('course_id', 0);
		$content  = $input->post->get('content', '', 'RAW');

		require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/models/aiknowledgeartefact.php';
		$model  = new TjlmsModelAiknowledgeartefact;
		$result = $model->updateMaterialContent($id, $courseId, $content);

		echo json_encode($result);
		jexit();
	}

	/**
	 * Whether the current user may manage Knowledge Artefacts.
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
