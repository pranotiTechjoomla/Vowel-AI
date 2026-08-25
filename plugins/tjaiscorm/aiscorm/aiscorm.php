<?php
/**
 * @package    Shika
 * @author     Techjoomla | <extensions@techjoomla.com>
 * @copyright  Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 *
 * AI Scorm content-type plugin. Deliberately independent of plugins/tjscorm/nativescorm (no PHP
 * inheritance, no shared sub_format/scormtype identity) - it only reuses the same underlying,
 * non-plugin-specific library code (TechjoomlaCommon, tjlmsscormlib) and static player JS asset
 * that nativescorm itself relies on. Creation (zip extraction + manifest parsing) is done directly
 * by administrator/components/com_tjlms/controllers/aiscorm.php, not through this plugin - this
 * plugin exists only so the learner-facing player and lesson listings, which resolve their plugin
 * group dynamically from the lesson's `format` column, find a handler for `format = 'aiscorm'`.
 */

// No direct access
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;

/**
 * AI Scorm plugin.
 *
 * @since  5.0.7
 */
class PlgTjaiscormAiscorm extends CMSPlugin
{
	/**
	 * Get the #__tjlms_scorm row for a lesson, for the player to read version/entry/launch from.
	 * Same query shape as plugins/tjscorm/nativescorm's getscormDataforLesson().
	 *
	 * @param   int  $lessonid  Lesson id
	 *
	 * @return  object|null
	 *
	 * @since  5.0.7
	 */
	public function getscormDataforLesson($lessonid)
	{
		$db = Factory::getDbo();

		$query = $db->getQuery(true);
		$query->select('*');
		$query->from($db->quoteName('#__tjlms_scorm'));
		$query->where($db->quoteName('lesson_id') . ' = ' . (int) $lessonid);
		$query->order('id DESC');
		$db->setQuery($query);

		return $db->loadObject();
	}

	/**
	 * Fetches the scorm data a lesson needs at playback time. Dispatched from
	 * components/com_tjlms/models/lesson.php::getlesson_typedata() as
	 * onGetAdditional{pluginToTrigger}Data, where pluginToTrigger comes from the media row's
	 * sub_format ('aiscorm.upload' -> 'aiscorm').
	 *
	 * @param   int  $lessonid  Lesson id
	 *
	 * @return  object|null
	 *
	 * @since  5.0.7
	 */
	public function onGetAdditionalaiscormData($lessonid)
	{
		return $this->getscormDataforLesson($lessonid);
	}

	/**
	 * Whether a lesson actually has scorm content configured - used when listing lessons
	 * (components/com_tjlms/models/course.php and the admin lesson/module listings) to decide
	 * whether it shows as ready.
	 *
	 * @param   int    $lessonId  Lesson id
	 * @param   mixed  $mediaObj  Media row for the lesson
	 *
	 * @return  mixed  $mediaObj if scorm data exists, false otherwise
	 *
	 * @since  5.0.7
	 */
	public function onAdditionalaiscormFormatCheck($lessonId, $mediaObj)
	{
		if ($this->getscormDataforLesson($lessonId))
		{
			return $mediaObj;
		}

		return false;
	}

	/**
	 * Renders the player bootstrap script. Reuses the same generic, format-agnostic
	 * plugins/tjscorm/nativescorm/assets/js/nativescorm.js asset nativescorm itself uses - it's a
	 * thin periodic-ping script that only reads back whatever plgtype/plgname it's given here.
	 *
	 * @param   array  $config  Player config (lesson_id, attempt, file, sourcefilename, current)
	 *
	 * @return  string
	 *
	 * @since  5.0.7
	 */
	public function onaiscormrenderPluginHTML($config)
	{
		$input      = Factory::getApplication()->input;
		$mode       = $input->get('mode', '', 'STRING');
		$fileExt    = pathinfo($config['sourcefilename'], PATHINFO_EXTENSION);
		$scriptFile = JURI::root(true) . '/plugins/tjscorm/nativescorm/assets/js/nativescorm.js';

		return '
		<script type="text/javascript">
		var plugdataObject = {
			plgtype: "' . $this->_type . '",
			plgname: "' . $this->_name . '",
			plgtask:"updateData",
			lesson_id: ' . $config['lesson_id'] . ',
			attempt: ' . $config['attempt'] . ',
			file_id : "' . $config['file'] . '",
			type : "' . $fileExt . '",
			seekTo : ' . $config['current'] . ',
			mode:  "' . $mode . '"
		};
		</script>
		<script src="' . $scriptFile . '"></script>';
	}

	/**
	 * Whether an aiscorm-format lesson is passable. Same as nativescorm's onisPassable_tjscorm().
	 *
	 * @return  boolean
	 *
	 * @since  5.0.7
	 */
	public function onisPassable_tjaiscorm()
	{
		return true;
	}

	/**
	 * Tells the admin "Lesson Format" tab (administrator/.../views/lesson/tmpl/default_format.php)
	 * that an aiscorm-format lesson has one subformat option: this plugin. Without this, that tab
	 * shows a blank, untranslated COM_TJLMS_AISCORM_SUBFORMAT_OPTIONS dropdown with no content -
	 * every lesson still passes through this tab (Basic Details/Lesson Format/Associate Files),
	 * even one created via the one-click AI Scorm flow. Same shape as nativescorm's
	 * onGetSubFormat_tjscormContentInfo().
	 *
	 * @param   array  $config  Plugin element names this should respond for
	 *
	 * @return  array|null
	 *
	 * @since  5.0.7
	 */
	public function onGetSubFormat_tjaiscormContentInfo($config = array('aiscorm'))
	{
		if (!in_array($this->_name, $config))
		{
			return;
		}

		$obj = array();
		$obj['name']       = $this->params->get('plugin_name', 'AI Scorm');
		$obj['id']         = $this->_name;
		$obj['assessment'] = $this->params->get('assessment', '0');

		return $obj;
	}

	/**
	 * Renders the "Lesson Format" tab content for an aiscorm-format lesson: read-only package info
	 * (download/preview), no re-upload form - AI Scorm lessons are only ever created via the
	 * one-click flow, never re-uploaded through this tab. Same shape as nativescorm's
	 * onGetSubFormat_nativescormContentHTML(), pointed at this plugin's own tmpl/creator.php.
	 *
	 * @param   int     $mod_id       Module id
	 * @param   int     $lesson_id    Lesson id
	 * @param   object  $lesson       Lesson row
	 * @param   mixed   $comp_params  Component params
	 *
	 * @return  string
	 *
	 * @since  5.0.7
	 */
	public function onGetSubFormat_aiscormContentHTML($mod_id, $lesson_id, $lesson, $comp_params)
	{
		$scormLesson = $this->getscormDataforLesson($lesson_id);

		ob_start();
		$layout = PluginHelper::getLayoutPath($this->_type, $this->_name, 'creator');
		include $layout;
		$html = ob_get_contents();
		ob_end_clean();

		return $html;
	}
}
