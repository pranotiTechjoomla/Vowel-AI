<?php
/**
 * @package    Tjreports
 * @copyright  Copyright (C) 2017 - 2018. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */
// No direct access
defined('_JEXEC') or die('Restricted access');

JLoader::import('com_tjreports.models.reports', JPATH_SITE . '/components');
use Joomla\CMS\MVC\Model\AdminModel;

/**
 * plugin from tjreporsts
 *
 * @since  1.0.0
 */

class TjreportsModelRsform extends TjreportsModelReports
{
	protected $plgparam = null;

	protected $rsmodel = null;

	protected $excludeColumns = array('ClientID', 'Client', 'formId', 'Submit');

	protected $mappedColumns = array('ClientTitle' => 'Event Title');

	/**
	 * Constructor.
	 *
	 * @param   array  $config  An optional associative array of configuration settings.
	 *
	 * @see     JModelLegacy
	 * @since   1.6
	 */
	public function __construct($config = array())
	{
		$app 	= JFactory::getApplication();
		$input 	= $app->input;

		$lang = JFactory::getLanguage();
		$lang->load('plg_tjreports_rsform', JPATH_ADMINISTRATOR);

		JLoader::import('components.com_rsform.helpers.rsform', JPATH_ADMINISTRATOR);
		JLoader::import('components.com_rsform.models.submissions', JPATH_ADMINISTRATOR);

		$plugin = JPluginHelper::getPlugin('tjreports', 'rsform');
		$this->plgparam = new JRegistry($plugin->params);

		$filters      = $input->get('filters', array(), 'ARRAY');
		$fromSelected = (array) $this->plgparam->get('form');
		$formID       = isset($filters['formid']) ? $filters['formid'] : reset($fromSelected);

		$search = isset($filters['search']) ? $filters['search'] : '';

		$filters['formid'] = $formID;
		$filters['eventid'] = $ClientID;
		$input->set('filters', $filters);
		$input->set('formId', $formID);
		$input->set('search', $search);

		// Should be in the last after filter set
		$this->rsmodel = JModelLegacy::getInstance('Submissions', 'RSFormModel');

		$columns  = $this->rsmodel->getHeaders();

		$this->columns = array();

		foreach ($columns as $key => $col)
		{
			$this->columns = array_merge($this->columns, array($col => array('title' => $col, 'table_column' => '')));
		}

		if (!$this->rsmodel)
		{
			$this->setTJRMessages('RS Form component is missing.');
		}

		parent::__construct($config);
	}

	/**
	 * Get client of this plugin
	 *
	 * @return STRING Client
	 *
	 * @since   2.0
	 * */
	public function getPluginDetail()
	{
		$detail = array('client' => 'com_tjlms', 'title' => JText::_('PLG_TJREPORTS_RSFORM'));

		return $detail;
	}

	/**
	 * Create an array of filters
	 *
	 * @return    void
	 *
	 * @since    1.0
	 */
	public function displayFilters()
	{
		$myTeam = false;

		JLoader::register('JticketingReportsHelper', JPATH_SITE . '/components/com_jticketing/helpers/reports.php');
		$jticketingReportsHelper = new JticketingReportsHelper;

		$eventFilter = $jticketingReportsHelper->getEventFilterOptions($myTeam);

		if (!$this->rsmodel)
		{
			return array();
		}

		$forms        = $this->rsmodel->getForms();
		$fromSelected = $this->plgparam->get('form');

		$formToshow = array();

		foreach ($forms as $f)
		{
			if (in_array($f->value, $fromSelected))
			{
				$formToshow[] = $f;
			}
		}

		$input       = JFactory::getApplication()->input;
		$searchValue = $input->get('formId', 0);

		$filterHtml  = '<div class="input-append input-group">';
		$filterHtml .= JHtml::_('select.genericlist', $formToshow, 'filters[formid]',
					'class="filter-input" size="1" onchange="document.getElementById(\'ul-columns-name\').remove();tjrContentUI.report.submitTJRData();"',
					'value', 'text', $searchValue
					);
		$filterHtml	.= '</div>';

		$dispFilters = array(
			array(
				'EventTitle' => array(
					'search_type' => 'select', 'select_options' => $eventFilter, 'type' => 'equal', 'searchin' => 'sv.FieldValue')
			),
			array(
				'search' => array(
					'search_type' => 'text'
				),
				'formid' => array(
					'search_type' => 'html', 'html' => $filterHtml
				)
			)
		);

		$filters = $this->getState('filters');

		if (!empty($filters['EventTitle']))
		{
			unset($dispFilters[0]['EventTitle']['searchin']);
		}

		return $dispFilters;
	}

	/**
	 * Method to get a JDatabaseQuery object for retrieving the data set from a database.
	 *
	 * @return  JDatabaseQuery  A JDatabaseQuery object to retrieve the data set.
	 *
	 * @since   1.6
	 */
	public function getListQuery()
	{
		$db        = $this->_db;
		$query     = parent::getListQuery();
		$colToshow = $this->getState('colToshow');
		$filters   = $this->getState('filters');

		$input  = JFactory::getApplication()->input;
		$formId = $input->get('formId', 0);

		$query->select('s.*');
		$query->from($db->quoteName('#__rsform_submissions', 's'));
		$query->join('INNER', $db->quoteName('#__rsform_submission_values',
			'sv') . ' ON (' . $db->quoteName('s.SubmissionId') . ' = ' . $db->quoteName('sv.SubmissionId') . ')');

		$columns  = $this->rsmodel->getHeaders();

		foreach ($columns as $key => $col)
		{
			if (in_array($col, $colToshow))
			{
				$query->select('max(case when sv.FieldName = "' . $col . '" then sv.FieldValue end) AS "' . $col . '"');
			}

			if (array_key_exists($col, $filters) && !empty($filters['EventTitle']))
			{
				require_once JPATH_SITE . '/components/com_jticketing/models/eventform.php';
				$model = AdminModel::getInstance('EventForm', 'JticketingModel');
				$eventDetails = $model->getItem($filters['EventTitle']);

				$query->having('EventTitle = "' . $eventDetails->title . '"');
			}
		}

		$query->where('s.FormId = ' . $formId);

		$query->group($db->quoteName('sv.SubmissionId'));

		return $query;
	}
}
