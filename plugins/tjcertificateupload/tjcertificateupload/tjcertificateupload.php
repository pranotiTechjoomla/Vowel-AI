<?php
/**
 * @package    Shika
 * @author     TechJoomla | <extensions@techjoomla.com>
 * @copyright  Copyright (C) 2005 - 2026. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Filesystem\File;
use Joomla\CMS\Filesystem\Folder;

/**
 * Certificate Upload lesson type plugin for Joomla 5.
 *
 * Learners must upload an external certificate to satisfy lesson completion.
 * Admin configures: accepted file types, max size, instructions.
 *
 * @since  1.0.0
 */
class PlgTjcertificateuploadTjcertificateupload extends CMSPlugin
{
	protected $autoloadLanguage = true;

	// -------------------------------------------------------------------------
	// Framework hook methods
	// -------------------------------------------------------------------------

	/**
	 * Returns plugin metadata for the lesson type selector.
	 * Event: onGetSubFormat_tjcertificateuploadContentInfo
	 *
	 * @param   array  $config  Allowed plugin IDs
	 *
	 * @return  array|null
	 *
	 * @since 1.0.0
	 */
	public function onGetSubFormat_tjcertificateuploadContentInfo($config = array('tjcertificateupload'))
	{
		if (!in_array($this->_name, $config))
		{
			return;
		}

		$obj               = array();
		$obj['name']       = $this->params->get('plugin_name', Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_PLUGIN_NAME'));
		$obj['id']         = $this->_name;
		$obj['assessment'] = $this->params->get('assessment', '0');

		return $obj;
	}

	/**
	 * Returns the admin lesson-creator HTML (config form).
	 * Event: onGetSubFormat_tjcertificateuploadContentHTML
	 *
	 * @param   int    $mod_id       Module ID
	 * @param   int    $lesson_id    Lesson ID
	 * @param   mixed  $lesson       Lesson object
	 * @param   array  $comp_params  Component params
	 *
	 * @return  string
	 *
	 * @since 1.0.0
	 */
	public function onGetSubFormat_tjcertificateuploadContentHTML($mod_id, $lesson_id, $lesson, $comp_params)
	{
		$plugin_name = $this->_name;

		return $this->buildLayout(
			compact('plugin_name', 'mod_id', 'lesson_id', 'lesson', 'comp_params'),
			'creator'
		);
	}

	/**
	 * Persists the admin-configured lesson settings.
	 * Event: onUpload_filesOntjcertificateupload
	 *
	 * @param   int     $lesson_id  Lesson ID
	 * @param   string  $filename   Unused for this lesson type
	 * @param   string  $filepath   Unused for this lesson type
	 *
	 * @return  bool
	 *
	 * @since 1.0.0
	 */
	public function onUpload_filesOntjcertificateupload($lesson_id, $filename = '', $filepath = '')
	{
		return true;
	}

	/**
	 * Validates the lesson format before saving.
	 * Event: onAdditionaltjcertificateuploadFormatCheck
	 *
	 * @param   int  $lessonId  Lesson ID
	 * @param   obj  $mediaObj  Media object
	 *
	 * @return  object
	 *
	 * @since 1.0.0
	 */
	public function onAdditionaltjcertificateuploadFormatCheck($lessonId, $mediaObj)
	{
		return $mediaObj;
	}

	/**
	 * Renders the learner-facing lesson view.
	 * Event: ontjcertificateuploadrenderPluginHTML
	 *
	 * @param   array  $config  Lesson data from the component
	 *
	 * @return  string
	 *
	 * @since 1.0.0
	 */
	public function ontjcertificateuploadrenderPluginHTML($config)
	{
		$app   = Factory::getApplication();
		$input = $app->input;

		$config['plgtask'] = 'TjcertificateuploadUploadCert';
		$config['plgtype'] = $this->_type;
		$config['plgname'] = $this->_name;
		$config['mode']    = $input->get('mode', '', 'STRING');

		$olUserId = Factory::getUser()->id;

		if (!$olUserId)
		{
			$config['mode'] = 'preview';
		}

		$lesson_id = isset($config['lesson_id']) ? (int) $config['lesson_id'] : 0;

		$cfg = array();

		if (!empty($config['source']))
		{
			$decoded = json_decode($config['source'], true);

			if (is_array($decoded))
			{
				$cfg = $decoded;
			}
		}

		$config['cfg']           = $cfg;
		$config['uploaded_cert'] = ($olUserId && $lesson_id)
			? $this->_getUploadedCertInfo($lesson_id, $olUserId)
			: null;

		return $this->buildLayout($config);
	}

	// -------------------------------------------------------------------------
	// AJAX task method (called via com_tjlms callSysPlgin task)
	// -------------------------------------------------------------------------

	/**
	 * Handles the learner's certificate file upload.
	 * Event: onTjcertificateuploadUploadCert
	 *
	 * @return  void  Outputs JSON and exits.
	 *
	 * @since 1.0.0
	 */
	public function onTjcertificateuploadUploadCert()
	{
		header('Content-type: application/json');

		$app       = Factory::getApplication();
		$oluser_id = Factory::getUser()->id;
		$post      = $app->input->post;
		$mode      = $post->get('mode', '', 'STRING');

		if ($mode === 'preview' || !$oluser_id)
		{
			echo json_encode(array('success' => false, 'message' => Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_PREVIEW_NO_UPLOAD')));
			$app->close();
		}

		$lesson_id = $post->get('lesson_id', 0, 'INT');
		$attempt   = $post->get('attempt', 1, 'INT');

		if (!$lesson_id)
		{
			echo json_encode(array('success' => false, 'message' => Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_ERR_INVALID_LESSON')));
			$app->close();
		}

		$cfg      = $this->_loadLessonConfig($lesson_id);
		$accepted  = !empty($cfg['accepted_file_types']) ? $cfg['accepted_file_types'] : array('pdf', 'jpg', 'png');
		$max_bytes = (!empty($cfg['max_file_size']) ? (int) $cfg['max_file_size'] : 10) * 1024 * 1024;
		$max_mb    = !empty($cfg['max_file_size']) ? (int) $cfg['max_file_size'] : 10;

		$rawFiles = isset($_FILES['certificate_file']) ? $_FILES['certificate_file'] : null;

		if (empty($rawFiles) || empty($rawFiles['name']) || (is_array($rawFiles['name']) && empty(array_filter($rawFiles['name']))))
		{
			echo json_encode(array('success' => false, 'message' => Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_ERR_NO_FILE_SELECTED')));
			$app->close();
		}

		$files = array();

		if (is_array($rawFiles['name']))
		{
			foreach ($rawFiles['name'] as $i => $name)
			{
				if (empty($name))
				{
					continue;
				}

				if ($rawFiles['error'][$i] !== UPLOAD_ERR_OK)
				{
					echo json_encode(array('success' => false, 'message' => Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_ERR_UPLOAD_FAILED')));
					$app->close();
				}

				$files[] = array('name' => $name, 'tmp_name' => $rawFiles['tmp_name'][$i], 'size' => $rawFiles['size'][$i]);
			}
		}
		else
		{
			if ($rawFiles['error'] !== UPLOAD_ERR_OK)
			{
				echo json_encode(array('success' => false, 'message' => Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_ERR_UPLOAD_FAILED')));
				$app->close();
			}

			$files[] = array('name' => $rawFiles['name'], 'tmp_name' => $rawFiles['tmp_name'], 'size' => $rawFiles['size']);
		}

		if (empty($files))
		{
			echo json_encode(array('success' => false, 'message' => Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_ERR_NO_FILE_SELECTED')));
			$app->close();
		}

		foreach ($files as $file)
		{
			$ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

			if (!in_array($ext, $accepted))
			{
				echo json_encode(array(
					'success' => false,
					'message' => Text::sprintf('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_ERR_INVALID_TYPE', strtoupper(implode(', ', $accepted))),
				));
				$app->close();
			}

			if ($file['size'] > $max_bytes)
			{
				echo json_encode(array(
					'success' => false,
					'message' => Text::sprintf('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_ERR_FILE_TOO_LARGE', $max_mb),
				));
				$app->close();
			}
		}

		$uploadDir = JPATH_ROOT . '/uploads/tjcertificateupload/' . $lesson_id . '/' . $oluser_id;

		if (!Folder::exists($uploadDir))
		{
			Folder::create($uploadDir);
			File::write($uploadDir . '/index.html', '');
		}

		$savedFiles = array();

		foreach ($files as $file)
		{
			$ext       = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
			$safe_name = 'cert_' . time() . '_' . mt_rand(1000, 9999) . '.' . $ext;
			$dest      = $uploadDir . '/' . $safe_name;

			if (!File::upload($file['tmp_name'], $dest))
			{
				echo json_encode(array('success' => false, 'message' => Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_ERR_SAVE_FAILED')));
				$app->close();
			}

			$savedFiles[] = array(
				'filename'    => $file['name'],
				'stored_as'   => $safe_name,
				'uploaded_at' => date('Y-m-d H:i:s'),
			);
		}

		File::write($uploadDir . '/meta.json', json_encode(array(
			'files'     => $savedFiles,
			'lesson_id' => $lesson_id,
			'user_id'   => $oluser_id,
		)));

		foreach ($savedFiles as $savedFile)
		{
			$this->_storeAsExternalCertificate($lesson_id, $oluser_id, $savedFile);
		}

		$tracking = $this->_markLessonComplete($lesson_id, $oluser_id, $attempt);

		echo json_encode(array(
			'success'        => true,
			'message'        => Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_UPLOAD_SUCCESS'),
			'files'          => array_map(function ($f) { return $f['filename']; }, $savedFiles),
			'autoplaylesson' => $tracking->autoplaylesson,
			'lessonUrl'      => $tracking->lessonUrl,
		));

		$app->close();
	}

	// -------------------------------------------------------------------------
	// AJAX task method — remove a previously uploaded file
	// -------------------------------------------------------------------------

	/**
	 * Removes a single learner-uploaded certificate file.
	 * Event: onTjcertificateuploadRemoveCert
	 *
	 * @return  void  Outputs JSON and exits.
	 *
	 * @since 1.0.0
	 */
	public function onTjcertificateuploadRemoveCert()
	{
		header('Content-type: application/json');

		$app       = Factory::getApplication();
		$oluser_id = Factory::getUser()->id;
		$post      = $app->input->post;

		if (!$oluser_id)
		{
			echo json_encode(array('success' => false, 'message' => Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_PREVIEW_NO_UPLOAD')));
			$app->close();
		}

		$lesson_id = $post->get('lesson_id', 0, 'INT');
		$stored_as = $post->get('stored_as', '', 'STRING');

		if (!$lesson_id || !$stored_as)
		{
			echo json_encode(array('success' => false, 'message' => Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_ERR_INVALID_LESSON')));
			$app->close();
		}

		// Sanitise to prevent path traversal
		$safe_stored_as = basename($stored_as);
		$uploadDir      = JPATH_ROOT . '/uploads/tjcertificateupload/' . (int) $lesson_id . '/' . (int) $oluser_id;
		$filePath       = $uploadDir . '/' . $safe_stored_as;

		// Delete the physical file if it exists
		if (File::exists($filePath))
		{
			File::delete($filePath);
		}

		// Update meta.json – remove only this file entry
		$metaFile = $uploadDir . '/meta.json';

		if (file_exists($metaFile))
		{
			$meta = json_decode(file_get_contents($metaFile), true);

			if (isset($meta['files']))
			{
				$safe = $safe_stored_as; // needed inside closure scope

				$meta['files'] = array_values(
					array_filter($meta['files'], function ($f) use ($safe) {
						return $f['stored_as'] !== $safe;
					})
				);
			}

			File::write($metaFile, json_encode($meta));
		}

		echo json_encode(array(
			'success' => true,
			'message' => Text::_('PLG_TJCERTIFICATEUPLOAD_TJCERTIFICATEUPLOAD_REMOVE_SUCCESS'),
		));

		$app->close();
	}

	// -------------------------------------------------------------------------
	// Layout helper
	// -------------------------------------------------------------------------

	/**
	 * Loads a tmpl layout with the given variables in scope.
	 *
	 * @param   array   $vars    Variables to extract into the layout scope
	 * @param   string  $layout  Layout name (default: 'default')
	 *
	 * @return  string
	 *
	 * @since 1.0.0
	 */
	public function buildLayout($vars, $layout = 'default')
	{
		ob_start();
		$layout = PluginHelper::getLayoutPath($this->_type, $this->_name, $layout);
		include $layout;
		$html = ob_get_contents();
		ob_end_clean();

		return $html;
	}

	// -------------------------------------------------------------------------
	// Private helpers
	// -------------------------------------------------------------------------

	private function _storeAsExternalCertificate($lesson_id, $user_id, array $file)
	{
		require_once JPATH_ADMINISTRATOR . '/components/com_tjcertificate/includes/tjcertificate.php';

		if (!class_exists('TJCERT'))
		{
			return false;
		}

		$cert = TJCERT::Certificate();
		$cert->setClient('external');
		$cert->setClientId(0);
		$cert->setUserId((int) $user_id);
		$cert->is_external = 1;
		$cert->created_by  = (int) $user_id;
		$cert->state       = 1;
		$cert->name        = $file['filename'];
		$cert->cert_url    = Uri::root() . 'uploads/tjcertificateupload/' . (int) $lesson_id . '/' . (int) $user_id . '/' . $file['stored_as'];

		return $cert->save();
	}

	private function _loadLessonConfig($lesson_id)
	{
		$db    = Factory::getDbo();
		$query = $db->getQuery(true)
			->select($db->quoteName('m.source'))
			->from($db->quoteName('#__tjlms_lessons', 'l'))
			->join('INNER', $db->quoteName('#__tjlms_media', 'm') . ' ON ' . $db->quoteName('m.id') . ' = ' . $db->quoteName('l.media_id'))
			->where($db->quoteName('l.id') . ' = ' . (int) $lesson_id);
		$db->setQuery($query);
		$source = $db->loadResult();

		if ($source)
		{
			$cfg = json_decode($source, true);

			if (is_array($cfg))
			{
				return $cfg;
			}
		}

		return array();
	}

	private function _getUploadedCertInfo($lesson_id, $user_id)
	{
		$meta = JPATH_ROOT . '/uploads/tjcertificateupload/' . (int) $lesson_id . '/' . (int) $user_id . '/meta.json';

		if (file_exists($meta))
		{
			$data = json_decode(file_get_contents($meta), true);

			if (isset($data['files']))
			{
				return $data;
			}

			return array('files' => array($data), 'lesson_id' => $lesson_id, 'user_id' => $user_id);
		}

		return null;
	}

	private function _markLessonComplete($lesson_id, $user_id, $attempt)
	{
		require_once JPATH_SITE . '/components/com_tjlms/helpers/tracking.php';
		$trackingHelper = new ComtjlmstrackingHelper;

		$trackObj                   = new stdClass;
		$trackObj->attempt          = $attempt;
		$trackObj->score            = 0;
		$trackObj->lesson_status    = 'completed';
		$trackObj->current_position = 1;
		$trackObj->time_spent       = 0;

		require_once JPATH_ADMINISTRATOR . '/components/com_tjlms/includes/lesson.php';
		$lesson = new TjLmsLesson;
		$lesson->load($lesson_id);

		$trackingObj             = new stdClass;
		$trackingObj->trackingid = $trackingHelper->update_lesson_track($lesson_id, $user_id, $trackObj);

		$autoplayobj                 = $lesson->autoplaylesson($lesson, $trackObj);
		$trackingObj->autoplaylesson = $autoplayobj->autoplaylesson;
		$trackingObj->lessonUrl      = $autoplayobj->lessonUrl;

		return $trackingObj;
	}
}
