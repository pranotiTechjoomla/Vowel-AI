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
use Joomla\CMS\Filesystem\File;
use Joomla\CMS\Filesystem\Folder;
use Joomla\CMS\Filter\InputFilter;

require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/helpers/aiknowledgeartefact.php';

/**
 * AI Knowledge Artefact model - handles the synchronous upload + AI conversion pipeline.
 *
 * @since  5.0.1
 */
class TjlmsModelAiknowledgeartefact extends BaseDatabaseModel
{
	/**
	 * Allowed file extensions per uploadable source type.
	 *
	 * @var  array
	 */
	private $allowedExtensions = array(
		'pdf'   => array('pdf'),
		'doc'   => array('doc', 'docx'),
		'ppt'   => array('ppt', 'pptx'),
		'audio' => array('mp3', 'wav', 'm4a', 'aac'),
		'video' => array('mp4', 'mov', 'avi', 'mkv'),
	);

	/**
	 * Returns a reference to a Table object, always creating it.
	 *
	 * @param   string  $type    The table type to instantiate
	 * @param   string  $prefix  A prefix for the table class name. Optional.
	 * @param   array   $config  Configuration array for model. Optional.
	 *
	 * @return  Table
	 *
	 * @since  5.0.1
	 */
	public function getTable($type = 'Aiknowledgeartefact', $prefix = 'TjlmsTable', $config = array())
	{
		Table::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_tjlms/tables');

		return Table::getInstance($type, $prefix, $config);
	}

	/**
	 * Get the Knowledge Artefacts already created for a course.
	 *
	 * @param   int  $courseId  Course id
	 *
	 * @return  array
	 *
	 * @since  5.0.1
	 */
	public function getItemsForCourse($courseId)
	{
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query->select($db->quoteName(array(
				'id', 'title', 'source_type', 'source_filename', 'source_path',
				'source_url', 'material_filename', 'material_path', 'status', 'created_on',
			)))
			->from($db->quoteName('#__tjlms_ai_knowledge_artefact'))
			->where($db->quoteName('course_id') . ' = ' . (int) $courseId)
			->where($db->quoteName('state') . ' = 1')
			->order($db->quoteName('id') . ' DESC');

		$db->setQuery($query);

		return $db->loadObjectList();
	}

	/**
	 * Get the published lessons of a course, used for the "existing course content" source option.
	 *
	 * @param   int  $courseId  Course id
	 *
	 * @return  array
	 *
	 * @since  5.0.1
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
	 * Process a raw content source into a Knowledge Artefact synchronously: store the source
	 * on the filesystem, call the AI conversion service, and persist the result.
	 *
	 * @param   array  $data  array('course_id', 'source_type', 'title', 'source_url', 'existing_lesson_id', 'file' => $_FILES entry)
	 *
	 * @return  array  array('success' => bool, 'message' => string, 'item' => object|null)
	 *
	 * @since  5.0.1
	 */
	public function processUpload($data)
	{
		$courseId   = (int) $data['course_id'];
		$sourceType = $data['source_type'];

		if (!$courseId || !$sourceType)
		{
			return array('success' => false, 'message' => Text::_('COM_TJLMS_KA_INVALID_REQUEST'), 'item' => null);
		}

		$courseFolder = 'media/com_tjlms/courses/' . $courseId . '/';
		$absFolder    = JPATH_SITE . '/' . $courseFolder;

		if (!Folder::exists($absFolder))
		{
			Folder::create($absFolder);
		}

		$sourceFilename = '';
		$sourcePath     = '';
		$sourceUrl      = '';
		$rawContent     = '';
		$title          = trim($data['title']);

		if ($sourceType === 'youtube')
		{
			$sourceUrl = trim($data['source_url']);

			if (!$sourceUrl)
			{
				return array('success' => false, 'message' => Text::_('COM_TJLMS_KA_YOUTUBE_URL_REQUIRED'), 'item' => null);
			}

			$title = $title ?: $sourceUrl;
		}
		elseif ($sourceType === 'existing_content')
		{
			$lessonId = (int) $data['existing_lesson_id'];

			if (!$lessonId)
			{
				return array('success' => false, 'message' => Text::_('COM_TJLMS_KA_LESSON_REQUIRED'), 'item' => null);
			}

			$db    = $this->getDbo();
			$query = $db->getQuery(true);
			$query->select($db->quoteName(array('title', 'description')))
				->from($db->quoteName('#__tjlms_lessons'))
				->where($db->quoteName('id') . ' = ' . $lessonId)
				->where($db->quoteName('course_id') . ' = ' . $courseId);
			$db->setQuery($query);
			$lesson = $db->loadObject();

			if (empty($lesson))
			{
				return array('success' => false, 'message' => Text::_('COM_TJLMS_KA_LESSON_NOT_FOUND'), 'item' => null);
			}

			$rawContent     = (string) $lesson->description;
			$title          = $title ?: $lesson->title;
			$sourceFilename = 'lesson-' . $lessonId . '-' . rand(0, (int) getrandmax()) . '.html';
			$sourcePath     = $courseFolder . $sourceFilename;

			if (!File::write($absFolder . $sourceFilename, $rawContent))
			{
				return array('success' => false, 'message' => Text::_('COM_TJLMS_KA_SOURCE_SAVE_FAILED'), 'item' => null);
			}
		}
		else
		{
			$file = $data['file'];

			if (empty($file) || !isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK)
			{
				return array('success' => false, 'message' => Text::_('COM_TJLMS_KA_FILE_REQUIRED'), 'item' => null);
			}

			$isSafe = InputFilter::isSafeFile($file, array('fobidden_ext_in_content' => false));

			if (!$isSafe)
			{
				return array('success' => false, 'message' => Text::_('COM_TJLMS_KA_FILE_NOT_SAFE'), 'item' => null);
			}

			$originalName = File::makeSafe($file['name']);
			$fileExt      = strtolower(File::getExt($originalName));

			if (empty($this->allowedExtensions[$sourceType]) || !in_array($fileExt, $this->allowedExtensions[$sourceType]))
			{
				return array('success' => false, 'message' => Text::_('COM_TJLMS_KA_INVALID_FILE_EXTENSION'), 'item' => null);
			}

			$sourceFilename = rand(0, (int) getrandmax()) . '.' . $fileExt;
			$sourcePath     = $courseFolder . $sourceFilename;

			if (!File::upload($file['tmp_name'], $absFolder . $sourceFilename, false, true))
			{
				return array('success' => false, 'message' => Text::_('COM_TJLMS_KA_UPLOAD_FAILED'), 'item' => null);
			}

			$title = $title ?: $originalName;
		}

		$row                   = $this->getTable();
		$row->course_id        = $courseId;
		$row->title            = $title;
		$row->source_type      = $sourceType;
		$row->source_filename  = $sourceFilename;
		$row->source_path      = $sourcePath;
		$row->source_url       = $sourceUrl;
		$row->storage          = 'local';
		$row->status           = 'processing';
		$row->created_by       = Factory::getUser()->id;
		$row->created_on       = Factory::getDate()->toSql();

		if (!$row->store())
		{
			return array('success' => false, 'message' => $row->getError(), 'item' => null);
		}

		$aiHelper      = new TjlmsHelperAiknowledgeartefact;
		$absSourcePath = $sourcePath ? JPATH_SITE . '/' . $sourcePath : '';
		$result        = $aiHelper->convertToMarkdown($sourceType, $absSourcePath, $sourceUrl, $rawContent, $title);

		if ($result['success'])
		{
			// Place the generated .md file alongside the source, in the same course folder.
			$mdFilename = File::stripExt($sourceFilename) . '.md';
			$absMdPath  = $absFolder . $mdFilename;

			if (File::write($absMdPath, $result['markdown']))
			{
				$row->status            = 'processed';
				$row->content            = $result['markdown'];
				$row->material_filename  = $mdFilename;
				$row->material_path      = $courseFolder . $mdFilename;
			}
			else
			{
				$result['success'] = false;
				$result['error']   = Text::_('COM_TJLMS_KA_MATERIAL_SAVE_FAILED');
				$row->status        = 'failed';
				$row->error_message = $result['error'];
			}
		}
		else
		{
			$row->status        = 'failed';
			$row->error_message = $result['error'];
		}

		$row->store();

		return array(
			'success' => $result['success'],
			'message' => $result['success'] ? Text::_('COM_TJLMS_KA_PROCESS_SUCCESS') : $result['error'],
			'item'    => $row,
		);
	}

	/**
	 * Delete a Knowledge Artefact: removes the source and generated .md files from the
	 * filesystem, then removes the database row.
	 *
	 * @param   int  $id        Knowledge Artefact id
	 * @param   int  $courseId  Course id, to make sure the item actually belongs to this course
	 *
	 * @return  array  array('success' => bool, 'message' => string)
	 *
	 * @since  5.0.2
	 */
	public function deleteItem($id, $courseId)
	{
		$row = $this->getTable();

		if (!$row->load((int) $id) || (int) $row->course_id !== (int) $courseId)
		{
			return array('success' => false, 'message' => Text::_('COM_TJLMS_KA_ITEM_NOT_FOUND'));
		}

		$siteRoot = JPATH_SITE . '/';

		if ($row->source_path && File::exists($siteRoot . $row->source_path))
		{
			File::delete($siteRoot . $row->source_path);
		}

		if ($row->material_path && File::exists($siteRoot . $row->material_path))
		{
			File::delete($siteRoot . $row->material_path);
		}

		if (!$row->delete())
		{
			return array('success' => false, 'message' => $row->getError());
		}

		return array('success' => true, 'message' => Text::_('COM_TJLMS_KA_DELETE_SUCCESS'));
	}

	/**
	 * Get the current generated markdown content of a Knowledge Artefact, for review/editing.
	 *
	 * @param   int  $id        Knowledge Artefact id
	 * @param   int  $courseId  Course id, to make sure the item actually belongs to this course
	 *
	 * @return  array  array('success' => bool, 'message' => string, 'title' => string, 'content' => string)
	 *
	 * @since  5.0.3
	 */
	public function getItemContent($id, $courseId)
	{
		$row = $this->getTable();

		if (!$row->load((int) $id) || (int) $row->course_id !== (int) $courseId)
		{
			return array('success' => false, 'message' => Text::_('COM_TJLMS_KA_ITEM_NOT_FOUND'), 'title' => '', 'content' => '');
		}

		return array('success' => true, 'message' => '', 'title' => $row->title, 'content' => (string) $row->content);
	}

	/**
	 * Save an admin's edits to a Knowledge Artefact's markdown: overwrites the .md file on
	 * the filesystem and the DB row's content, so the AI output can be audited and corrected.
	 *
	 * @param   int     $id        Knowledge Artefact id
	 * @param   int     $courseId  Course id, to make sure the item actually belongs to this course
	 * @param   string  $content   The edited markdown content
	 *
	 * @return  array  array('success' => bool, 'message' => string)
	 *
	 * @since  5.0.3
	 */
	public function updateMaterialContent($id, $courseId, $content)
	{
		$row = $this->getTable();

		if (!$row->load((int) $id) || (int) $row->course_id !== (int) $courseId)
		{
			return array('success' => false, 'message' => Text::_('COM_TJLMS_KA_ITEM_NOT_FOUND'));
		}

		if ($row->material_path)
		{
			if (!File::write(JPATH_SITE . '/' . $row->material_path, $content))
			{
				return array('success' => false, 'message' => Text::_('COM_TJLMS_KA_MATERIAL_SAVE_FAILED'));
			}
		}

		$row->content = $content;

		if (!$row->store())
		{
			return array('success' => false, 'message' => $row->getError());
		}

		return array('success' => true, 'message' => Text::_('COM_TJLMS_KA_MATERIAL_UPDATE_SUCCESS'));
	}
}
