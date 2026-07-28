<?php
/**
 * @package     Tjlms.Plugin
 * @subpackage  Tjlms.TJReport.Journey
 *
 * @copyright   Copyright (C) 2005 - 2020 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;

JLoader::import('com_tjreports.models.reports', JPATH_SITE . '/components');

/**
 * Journey report plugin of TJReport – track users assigned to learning journeys.
 *
 * @since  1.0.0
 */
class TjreportsModelJourneyreport extends TjreportsModelReports
{
	protected $default_order = 'j.title';

	protected $default_order_dir = 'ASC';

	public $showSearchResetButton = false;

	/**
	 * Cache for course completion checks.
	 *
	 * @var array<int, array<int, bool>>
	 */
	protected $courseCompletionCache = array();

	/**
	 * Constructor.
	 *
	 * @param   array  $config  An optional associative array of configuration settings.
	 *
	 * @since   1.0.0
	 */
	public function __construct($config = array())
	{
		$lang = Factory::getLanguage();
		$base_dir = JPATH_SITE . '/administrator';
		$lang->load('com_tjlms', $base_dir);

		$this->columns = array(
			'journey_id'        => array('table_column' => 'j.id', 'title' => 'PLG_TJREPORTS_JOURNEYREPORT_JOURNEY_ID'),
			'journey_title'     => array('table_column' => 'j.title', 'title' => 'PLG_TJREPORTS_JOURNEYREPORT_JOURNEY_TITLE'),
			'journey_progress'  => array('title' => 'PLG_TJREPORTS_JOURNEYREPORT_JOURNEY_PROGRESS', 'disable_sorting' => true),
			'user_id'           => array('table_column' => 'u.id', 'title' => 'PLG_TJREPORTS_JOURNEYREPORT_USER_ID'),
			'name'              => array('table_column' => 'u.name', 'title' => 'PLG_TJREPORTS_JOURNEYREPORT_USER_NAME'),
			'username'          => array('table_column' => 'u.username', 'title' => 'PLG_TJREPORTS_JOURNEYREPORT_USERNAME'),
			'email'             => array('table_column' => 'u.email', 'title' => 'PLG_TJREPORTS_JOURNEYREPORT_EMAIL', 'emailColumn' => true),
		);

		parent::__construct($config);
	}

	/**
	 * Get client and title for this report plugin.
	 *
	 * @return  array
	 *
	 * @since   1.0.0
	 */
	public function getPluginDetail()
	{
		return array(
			'client' => 'com_tjlms',
			'title'  => Text::_('PLG_TJREPORTS_JOURNEYREPORT_TITLE'),
		);
	}

	/**
	 * Get styles for the report view.
	 *
	 * @return  array
	 *
	 * @since   1.0.0
	 */
	public function getStyles()
	{
		return array(
			Uri::root(true) . '/media/com_tjlms/css/tjlms_backend.css',
			Uri::root(true) . '/media/com_tjlms/font-awesome/css/font-awesome.min.css',
		);
	}

	/**
	 * Build journey filter options from #__tjlms_journey.
	 *
	 * @return  array
	 *
	 * @since   1.0.0
	 */
	protected function getJourneyFilter()
	{
		$db = $this->_db;
		$query = $db->getQuery(true)
			->select($db->quoteName(array('id', 'title')))
			->from($db->quoteName('#__tjlms_journey'))
			->order($db->quoteName('title') . ' ASC');
		$db->setQuery($query);
		$rows = $db->loadObjectList();

		$options = array();
		$options[] = HTMLHelper::_('select.option', '', Text::_('PLG_TJREPORTS_JOURNEYREPORT_FILTER_SELECT_JOURNEY'));

		foreach ($rows as $row)
		{
			$options[] = HTMLHelper::_('select.option', $row->id, $row->title);
		}

		return $options;
	}

	/**
	 * Create an array of filters for the report.
	 *
	 * @return  array
	 *
	 * @since   1.0.0
	 */
	public function displayFilters()
	{
		$journeyFilter = $this->getJourneyFilter();

		try
		{
			JLoader::import('components.com_tjlms.models.reports', JPATH_ADMINISTRATOR);
			$tjlmsReports = new TjlmsModelReports;
			$userFilter   = $tjlmsReports->getUserFilter(false);
		}
		catch (\Exception $e)
		{
			$userFilter = array(HTMLHelper::_('select.option', '', Text::_('PLG_TJREPORTS_JOURNEYREPORT_FILTER_SELECT_USER')));
		}

		$dispFilters = array(
			array(
				'journey_id' => array(
					'search_type'   => 'select',
					'select_options' => $journeyFilter,
					'type'          => 'equal',
					'searchin'      => 'j.id',
				),
				'journey_title' => array(
					'search_type' => 'text',
					'searchin'    => 'j.title',
				),
				'user_id' => array(
					'search_type' => 'text',
					'type'        => 'equal',
					'searchin'    => 'u.id',
				),
				'name' => array(
					'search_type' => 'text',
					'searchin'    => 'u.name',
				),
				'username' => array(
					'search_type'   => 'select',
					'select_options' => $userFilter,
					'type'          => 'equal',
					'searchin'      => 'u.id',
				),
				'email' => array(
					'search_type' => 'text',
					'searchin'    => 'u.email',
				),
			),
		);

		return $dispFilters;
	}

	/**
	 * Build the list query for user–journey assignments.
	 *
	 * @return  JDatabaseQuery
	 *
	 * @since   1.0.0
	 */
	protected function getListQuery()
	{
		$db    = $this->_db;
		$query = parent::getListQuery();
		$colToshow = $this->getState('colToshow');
		$filters   = $this->getState('filters');

		$query->select(array(
			'uj.userid',
			'uj.journeyid',
			'j.id AS journey_id',
			'j.title AS journey_title',
			'j.courses AS journey_courses',
		));
		$query->from($db->quoteName('#__tjlms_user_journey', 'uj'));
		$query->join('INNER', $db->quoteName('#__tjlms_journey', 'j') . ' ON ' . $db->quoteName('j.id') . ' = ' . $db->quoteName('uj.journeyid'));
		$query->join('INNER', $db->quoteName('#__users', 'u') . ' ON ' . $db->quoteName('u.id') . ' = ' . $db->quoteName('uj.userid'));

		if (is_array($colToshow))
		{
			if (in_array('user_id', $colToshow))
			{
				$query->select($db->quoteName('u.id') . ' AS user_id');
			}
			if (in_array('name', $colToshow))
			{
				$query->select($db->quoteName('u.name'));
			}
			if (in_array('username', $colToshow))
			{
				$query->select($db->quoteName('u.username'));
			}
			if (in_array('email', $colToshow))
			{
				$query->select($db->quoteName('u.email'));
			}
		}

		if (!empty($filters['journey_id']))
		{
			$query->where($db->quoteName('j.id') . ' = ' . (int) $filters['journey_id']);
		}
		if (!empty($filters['user_id']))
		{
			$query->where($db->quoteName('u.id') . ' = ' . (int) $filters['user_id']);
		}

		return $query;
	}

	/**
	 * Optionally post-process items (e.g. truncate description).
	 *
	 * @return  mixed
	 *
	 * @since   1.0.0
	 */
	public function getItems()
	{
		$items = parent::getItems();

		if (empty($items))
		{
			return $items;
		}

		$colToshow = $this->getState('colToshow');

		foreach ($items as &$item)
		{
			$userId = (int) ($item['user_id'] ?? $item['userid'] ?? 0);

			if (in_array('journey_progress', $colToshow))
			{
				$coursesList = array();

				if (!empty($item['journey_courses']))
				{
					$decoded = json_decode($item['journey_courses'], true);

					if (is_array($decoded))
					{
						$coursesList = $decoded;
					}
				}

				$totalCourses = 0;
				$completedCourses = 0;

				if (!empty($coursesList) && $userId)
				{
					require_once JPATH_SITE . '/components/com_tjlms/models/certificate.php';
					$tjlmsModelCertificate = new TjlmsModelCertificate;

					foreach ($coursesList as $course)
					{
						$courseId = 0;

						if (is_array($course) && isset($course['id']))
						{
							$courseId = (int) $course['id'];
						}
						elseif (is_object($course) && isset($course->id))
						{
							$courseId = (int) $course->id;
						}

						if (!$courseId)
						{
							continue;
						}

						$totalCourses++;

						if (!isset($this->courseCompletionCache[$userId][$courseId]))
						{
							$this->courseCompletionCache[$userId][$courseId] = (bool) $tjlmsModelCertificate->checkIfCourseCompleted($userId, $courseId);
						}

						if ($this->courseCompletionCache[$userId][$courseId])
						{
							$completedCourses++;
						}
					}
				}

				$item['journey_progress'] = $completedCourses . '/' . $totalCourses;
			}
		}

		return $items;
	}

	/**
	 * GDS-style field definitions for exports/integrations.
	 *
	 * @return  array
	 *
	 * @since   1.0.0
	 */
	public function getGDSFields()
	{
		return array(
			array('name' => 'journey_id', 'label' => Text::_('PLG_TJREPORTS_JOURNEYREPORT_JOURNEY_ID'), 'dataType' => 'NUMBER', 'semantics' => array('conceptType' => 'DIMENSION')),
			array('name' => 'journey_title', 'label' => Text::_('PLG_TJREPORTS_JOURNEYREPORT_JOURNEY_TITLE'), 'dataType' => 'STRING', 'semantics' => array('conceptType' => 'DIMENSION')),
			array('name' => 'journey_progress', 'label' => Text::_('PLG_TJREPORTS_JOURNEYREPORT_JOURNEY_PROGRESS'), 'dataType' => 'STRING', 'semantics' => array('conceptType' => 'DIMENSION')),
			array('name' => 'user_id', 'label' => Text::_('PLG_TJREPORTS_JOURNEYREPORT_USER_ID'), 'dataType' => 'NUMBER', 'semantics' => array('conceptType' => 'DIMENSION')),
			array('name' => 'name', 'label' => Text::_('PLG_TJREPORTS_JOURNEYREPORT_USER_NAME'), 'dataType' => 'STRING', 'semantics' => array('conceptType' => 'DIMENSION')),
			array('name' => 'username', 'label' => Text::_('PLG_TJREPORTS_JOURNEYREPORT_USERNAME'), 'dataType' => 'STRING', 'semantics' => array('conceptType' => 'DIMENSION')),
			array('name' => 'email', 'label' => Text::_('PLG_TJREPORTS_JOURNEYREPORT_EMAIL'), 'dataType' => 'STRING', 'semantics' => array('conceptType' => 'DIMENSION')),
		);
	}
}
