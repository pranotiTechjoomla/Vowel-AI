<?php
/**
 * @package     VowelLMS
 * @subpackage  plg_tjreports_proctoringreport
 *
 * @author      Vowel LMS <balu.shinde@vowellms.com>
 * @copyright   Copyright (C) 2026 Vowel LMS. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;

JLoader::import('com_tjreports.models.reports', JPATH_SITE . '/components');

/**
 * Proctoring Report plugin for TJReports.
 * Shows all proctoring events (tab switches, face detection, fullscreen exits, etc.)
 * logged by plg_system_vowelproctor for each quiz attempt.
 *
 * @since 1.0.0
 */
class TjreportsModelProctoringreport extends TjreportsModelReports
{
	protected $default_order     = 'pl.created';
	protected $default_order_dir = 'DESC';

	/**
	 * Constructor — defines the report columns.
	 *
	 * @param   array  $config  Configuration array.
	 *
	 * @since 1.0.0
	 */
	public function __construct($config = array())
	{
		$this->columns = array(
			'attempt_id'    => array(
				'table_column'  => 'pl.attempt_id',
				'title'         => 'PLG_TJREPORTS_PROCTORINGREPORT_COL_SESSION',
				'not_show_hide' => false,
			),
			'user_name'     => array(
				'table_column' => 'u.name',
				'title'        => 'PLG_TJREPORTS_PROCTORINGREPORT_COL_STUDENT',
			),
			'username'      => array(
				'table_column' => 'u.username',
				'title'        => 'PLG_TJREPORTS_PROCTORINGREPORT_COL_USERNAME',
			),
			'email'         => array(
				'table_column' => 'u.email',
				'title'        => 'PLG_TJREPORTS_PROCTORINGREPORT_COL_EMAIL',
				'emailColumn'  => true,
				'isPiiColumn'  => true,
			),
			'quiz_title'    => array(
				'table_column'   => 'tt.title',
				'title'          => 'PLG_TJREPORTS_PROCTORINGREPORT_COL_QUIZ',
				'disable_sorting' => true,
			),
			'event_type'    => array(
				'table_column' => 'pl.event_type',
				'title'        => 'PLG_TJREPORTS_PROCTORINGREPORT_COL_EVENT',
			),
			'severity'      => array(
				'table_column' => 'pl.severity',
				'title'        => 'PLG_TJREPORTS_PROCTORINGREPORT_COL_SEVERITY',
			),
			'description'   => array(
				'table_column' => 'pl.description',
				'title'        => 'PLG_TJREPORTS_PROCTORINGREPORT_COL_DESCRIPTION',
			),
			'snapshot_path' => array(
				'table_column'    => 'pl.snapshot_path',
				'title'           => 'PLG_TJREPORTS_PROCTORINGREPORT_COL_SNAPSHOT',
				'disable_sorting' => true,
			),
			'recording'     => array(
				'table_column'    => 'pr.file_path',
				'title'           => 'PLG_TJREPORTS_PROCTORINGREPORT_COL_RECORDING',
				'disable_sorting' => true,
			),
			'created'       => array(
				'table_column' => 'pl.created',
				'title'        => 'PLG_TJREPORTS_PROCTORINGREPORT_COL_TIMESTAMP',
			),
		);

		parent::__construct($config);
	}

	/**
	 * Returns plugin metadata used by TJReports to list this report.
	 *
	 * @return  array
	 *
	 * @since 1.0.0
	 */
	public function getPluginDetail()
	{
		return array(
			'client' => 'com_tjlms',
			'title'  => Text::_('PLG_TJREPORTS_PROCTORINGREPORT_TITLE'),
		);
	}

	/**
	 * Additional stylesheets injected into the report page.
	 *
	 * @return  array  URLs
	 *
	 * @since 1.0.0
	 */
	public function getStyles()
	{
		return array(
			Uri::root(true) . '/media/com_tjlms/css/tjlms_backend.css',
			Uri::root(true) . '/media/com_tjlms/font-awesome/css/font-awesome.min.css',
		);
	}

	/**
	 * Builds the list query.
	 * Main table: #__vowel_proctoring_logs (alias pl)
	 * Joins: users, tmt_tests_attendees, tmt_tests, vowel_proctoring_recordings
	 *
	 * @return  JDatabaseQuery
	 *
	 * @since 1.0.0
	 */
	protected function getListQuery()
	{
		$db    = $this->_db;
		$query = parent::getListQuery();

		$query->select(array(
			'pl.id',
			'pl.attempt_id',
			'pl.user_id',
			'pl.event_type',
			'pl.severity',
			'pl.description',
			'pl.snapshot_path',
			'pl.ai_confidence',
			'pl.created',
			'u.name    AS user_name',
			'u.username',
			'u.email',
			'tt.title  AS quiz_title',
			'pr.file_path    AS recording',
			'pr.storage_type AS rec_storage_type',
			'pr.status       AS rec_status',
		));

		$query->from($db->quoteName('#__vowel_proctoring_logs', 'pl'));

		$query->join(
			'LEFT',
			$db->quoteName('#__users', 'u')
			. ' ON ' . $db->quoteName('u.id') . ' = ' . $db->quoteName('pl.user_id')
		);

		// Get quiz title via tmt_tests_attendees → tmt_tests
		// invite_id in attendees table = our attempt_id
		$query->join(
			'LEFT',
			$db->quoteName('#__tmt_tests_attendees', 'ta')
			. ' ON (' . $db->quoteName('ta.invite_id') . ' = ' . $db->quoteName('pl.attempt_id')
			. ' AND ' . $db->quoteName('ta.user_id') . ' = ' . $db->quoteName('pl.user_id') . ')'
		);

		$query->join(
			'LEFT',
			$db->quoteName('#__tmt_tests', 'tt')
			. ' ON ' . $db->quoteName('tt.id') . ' = ' . $db->quoteName('ta.test_id')
		);

		// Recording row for this attempt (one row per attempt_id)
		$query->join(
			'LEFT',
			$db->quoteName('#__vowel_proctoring_recordings', 'pr')
			. ' ON ' . $db->quoteName('pr.attempt_id') . ' = ' . $db->quoteName('pl.attempt_id')
		);

		// Permission gate — only admins with view-all access see all records
		$reportId = $this->getDefaultReport($this->name);
		$viewAll  = $this->checkpermissions($reportId);

		if (!$viewAll)
		{
			// Restrict to proctoring logs for quizzes the current user created
			$userId = (int) Factory::getUser()->id;
			$query->where($db->quoteName('tt.created_by') . ' = ' . $userId);
		}

		return $query;
	}

	/**
	 * Post-processes items: formats severity label, date, snapshot link, and recording link.
	 *
	 * @return  array|null
	 *
	 * @since 1.0.0
	 */
	public function getItems()
	{
		$items = parent::getItems();

		if (empty($items))
		{
			return $items;
		}

		$rootUrl = Uri::root();

		// Load S3 config from vowelproctor plugin params (once)
		$proParams = $this->getVowelProctorParams();
		$s3Enabled = !empty($proParams['enable_s3']) && (int) $proParams['enable_s3'] === 1;
		$s3Bucket  = trim((string) ($proParams['s3_bucket'] ?? ''));
		$s3Region  = trim((string) ($proParams['s3_region'] ?? 'us-east-1')) ?: 'us-east-1';
		$s3BaseUrl = ($s3Enabled && $s3Bucket)
			? 'https://' . $s3Bucket . '.s3.' . $s3Region . '.amazonaws.com/'
			: '';

		// Joomla site timezone — read directly from JConfig (Global Configuration → Server → Server Time Zone)
		$tzName = \Joomla\CMS\Factory::getConfig()->get('offset', 'UTC') ?: 'UTC';
		try
		{
			$siteTz = new \DateTimeZone($tzName);
		}
		catch (\Exception $e)
		{
			$siteTz = new \DateTimeZone('UTC');
		}

		$severityLabels = array(
			1 => Text::_('PLG_TJREPORTS_PROCTORINGREPORT_SEVERITY_LOW'),
			2 => Text::_('PLG_TJREPORTS_PROCTORINGREPORT_SEVERITY_MEDIUM'),
			3 => Text::_('PLG_TJREPORTS_PROCTORINGREPORT_SEVERITY_HIGH'),
		);

		$eventLabels = array(
			'tab_switch'           => 'Tab Switch',
			'window_blur'          => 'Window Blur',
			'fullscreen_exit'      => 'Fullscreen Exit',
			'webcam_started'       => 'Webcam Started',
			'webcam_denied'        => 'Webcam Denied',
			'webcam_unavailable'   => 'Webcam Unavailable',
			'snapshot'             => 'Snapshot',
			'face_not_detected'    => 'Face Not Detected',
			'multiple_faces'       => 'Multiple Faces',
			'face_detection_error' => 'Face Detection Error',
			'copy_paste_attempt'   => 'Copy/Paste Attempt',
			'right_click'          => 'Right-Click',
			'screen_share_attempt' => 'Screen Share',
			'screenshot_attempt'   => 'Screenshot Attempt',
		);

		foreach ($items as &$item)
		{
			// Severity → human-readable label
			$sev            = (int) $item['severity'];
			$item['severity'] = isset($severityLabels[$sev]) ? $severityLabels[$sev] : $sev;

			// Event type → human-readable label (fall back to raw value)
			$et               = $item['event_type'];
			$item['event_type'] = isset($eventLabels[$et]) ? $eventLabels[$et] : $et;

			// Timestamp — convert from UTC (DB storage) to site local timezone
			if (!empty($item['created']))
			{
				try
				{
					$utcDt = new \DateTime($item['created'], new \DateTimeZone('UTC'));
					$utcDt->setTimezone($siteTz);
					$item['created'] = $utcDt->format('Y-m-d H:i:s');
				}
				catch (\Exception $e)
				{
					// keep raw UTC value if parse fails
				}
			}

			// ── Snapshot link ─────────────────────────────────────────────────
			if (!empty($item['snapshot_path']))
			{
				$path = $item['snapshot_path'];

				// Local path starts with 'images/', everything else is an S3 key
				if (strpos($path, 'images/') === 0)
				{
					$url = $rootUrl . $path;
				}
				elseif ($s3BaseUrl)
				{
					$url = $s3BaseUrl . ltrim($path, '/');
				}
				else
				{
					$url = $rootUrl . $path; // best-effort fallback
				}

				$item['snapshot_path'] = '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8')
					. '" target="_blank" rel="noopener">View</a>';
			}
			else
			{
				$item['snapshot_path'] = '-';
			}

			// ── Recording link ────────────────────────────────────────────────
			$recStatus  = (string) ($item['rec_status']        ?? '');
			$recStorage = (string) ($item['rec_storage_type']  ?? '');
			$recPath    = (string) ($item['recording']         ?? '');

			if ($recPath === '' || in_array($recStatus, array('recording', 'processing'), true))
			{
				$badge = $recStatus
					? '<span style="color:#856404;background:#fff3cd;padding:2px 7px;border-radius:3px;font-size:0.85em">'
						. htmlspecialchars($recStatus, ENT_QUOTES, 'UTF-8') . '</span>'
					: '-';
				$item['recording'] = $badge;
			}
			elseif ($recStatus === 'failed')
			{
				$item['recording'] = '<span style="color:#721c24;background:#f8d7da;padding:2px 7px;border-radius:3px;font-size:0.85em">failed</span>';
			}
			else
			{
				// status = ready (or any non-empty path)
				if ($recStorage === 's3' && $s3BaseUrl)
				{
					$url = $s3BaseUrl . ltrim($recPath, '/');
				}
				else
				{
					$url = $rootUrl . $recPath;
				}

				$item['recording'] = '<a href="' . htmlspecialchars($url, ENT_QUOTES, 'UTF-8')
					. '" target="_blank" rel="noopener">Download</a>';
			}

			// quiz_title fallback
			if (empty($item['quiz_title']))
			{
				$item['quiz_title'] = '— (Session #' . $item['attempt_id'] . ')';
			}
		}

		return $items;
	}

	/**
	 * Loads the vowelproctor system plugin params from #__extensions.
	 *
	 * @return  array  Associative array of plugin params (empty on failure).
	 *
	 * @since 1.0.0
	 */
	private function getVowelProctorParams()
	{
		try
		{
			$db    = Factory::getDbo();
			$query = $db->getQuery(true)
				->select($db->quoteName('params'))
				->from($db->quoteName('#__extensions'))
				->where($db->quoteName('type')    . ' = ' . $db->quote('plugin'))
				->where($db->quoteName('folder')  . ' = ' . $db->quote('system'))
				->where($db->quoteName('element') . ' = ' . $db->quote('vowelproctor'));

			$db->setQuery($query);
			$json = $db->loadResult();

			if ($json)
			{
				$decoded = json_decode($json, true);

				return is_array($decoded) ? $decoded : array();
			}
		}
		catch (\Exception $e)
		{
			// Silently fall back — S3 URLs won't be generated
		}

		return array();
	}

	/**
	 * Defines the filter controls shown above the report table.
	 *
	 * @return  array
	 *
	 * @since 1.0.0
	 */
	public function displayFilters()
	{
		$db = $this->_db;

		// Severity dropdown
		$severityOptions = array(
			HTMLHelper::_('select.option', '', Text::_('PLG_TJREPORTS_PROCTORINGREPORT_FILTER_ALL_SEVERITY')),
			HTMLHelper::_('select.option', '1', Text::_('PLG_TJREPORTS_PROCTORINGREPORT_SEVERITY_LOW')),
			HTMLHelper::_('select.option', '2', Text::_('PLG_TJREPORTS_PROCTORINGREPORT_SEVERITY_MEDIUM')),
			HTMLHelper::_('select.option', '3', Text::_('PLG_TJREPORTS_PROCTORINGREPORT_SEVERITY_HIGH')),
		);

		// Event type dropdown
		$eventTypeOptions = array(
			HTMLHelper::_('select.option', '', Text::_('PLG_TJREPORTS_PROCTORINGREPORT_FILTER_ALL_EVENTS')),
			HTMLHelper::_('select.option', 'tab_switch',           'Tab Switch'),
			HTMLHelper::_('select.option', 'window_blur',          'Window Blur'),
			HTMLHelper::_('select.option', 'fullscreen_exit',      'Fullscreen Exit'),
			HTMLHelper::_('select.option', 'webcam_denied',        'Webcam Denied'),
			HTMLHelper::_('select.option', 'snapshot',             'Snapshot'),
			HTMLHelper::_('select.option', 'face_not_detected',    'Face Not Detected'),
			HTMLHelper::_('select.option', 'multiple_faces',       'Multiple Faces'),
			HTMLHelper::_('select.option', 'copy_paste_attempt',   'Copy/Paste Attempt'),
			HTMLHelper::_('select.option', 'right_click',          'Right-Click'),
			HTMLHelper::_('select.option', 'screen_share_attempt', 'Screen Share'),
			HTMLHelper::_('select.option', 'screenshot_attempt',   'Screenshot'),
		);

		// Username dropdown — users who have proctoring logs
		$usernameQuery = $db->getQuery(true)
			->select('DISTINCT u.username AS value, CONCAT(u.name, \' (\', u.username, \')\') AS text')
			->from($db->quoteName('#__users', 'u'))
			->join(
				'INNER',
				$db->quoteName('#__vowel_proctoring_logs', 'pl') . ' ON ' . $db->quoteName('pl.user_id') . ' = ' . $db->quoteName('u.id')
			)
			->order($db->quoteName('u.username') . ' ASC');

		$db->setQuery($usernameQuery);
		$usernameRows = $db->loadObjectList();

		$usernameOptions = array(HTMLHelper::_('select.option', '', '— All Users —'));

		foreach ($usernameRows as $row)
		{
			$usernameOptions[] = HTMLHelper::_('select.option', $row->value, $row->text);
		}

		// Quiz (test) dropdown — list all quizzes that have proctoring logs
		$quizQuery = $db->getQuery(true)
			->select('DISTINCT tt.id AS value, tt.title AS text')
			->from($db->quoteName('#__tmt_tests', 'tt'))
			->join(
				'INNER',
				$db->quoteName('#__tmt_tests_attendees', 'ta') . ' ON ' . $db->quoteName('ta.test_id') . ' = ' . $db->quoteName('tt.id')
			)
			->join(
				'INNER',
				$db->quoteName('#__vowel_proctoring_logs', 'pl') . ' ON ' . $db->quoteName('pl.attempt_id') . ' = ' . $db->quoteName('ta.invite_id')
			)
			->order($db->quoteName('tt.title') . ' ASC');

		$db->setQuery($quizQuery);
		$quizRows = $db->loadObjectList();

		$quizOptions = array(HTMLHelper::_('select.option', '', Text::_('PLG_TJREPORTS_PROCTORINGREPORT_FILTER_ALL_QUIZZES')));

		foreach ($quizRows as $row)
		{
			$quizOptions[] = HTMLHelper::_('select.option', $row->value, $row->text);
		}

		$dispFilters = array(
			// Row 1 — Select filters → rendered as Q icons in column headers
			array(
				'username' => array(
					'search_type'    => 'select',
					'select_options' => $usernameOptions,
					'type'           => 'equal',
					'searchin'       => 'u.username',
				),
				'quiz_title' => array(
					'search_type'    => 'select',
					'select_options' => $quizOptions,
					'type'           => 'equal',
					'searchin'       => 'tt.id',
				),
				'event_type' => array(
					'search_type'    => 'select',
					'select_options' => $eventTypeOptions,
					'type'           => 'equal',
					'searchin'       => 'pl.event_type',
				),
				'severity' => array(
					'search_type'    => 'select',
					'select_options' => $severityOptions,
					'type'           => 'equal',
					'searchin'       => 'pl.severity',
				),
			),
			// Row 3 — Date range
			array(
				'created' => array(
					'search_type'  => 'date.range',
					'searchin'     => 'pl.created',
					'created_from' => array('attrib' => array('placeholder' => 'From (YYYY-MM-DD)')),
					'created_to'   => array('attrib' => array('placeholder' => 'To (YYYY-MM-DD)')),
				),
			),
		);

		return $dispFilters;
	}
}
