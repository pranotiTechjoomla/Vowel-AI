<?php
/**
 * @package    Shika
 * @author     TechJoomla | <extensions@techjoomla.com>
 * @copyright  Copyright (C) 2009 - 2020. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */
// No direct access
defined('_JEXEC') or die('Restricted access');

JLoader::import('com_tjreports.models.reports', JPATH_SITE . '/components');
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Form\FormHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;

// If plg_system_sendemail enable then load following js
if (PluginHelper::isEnabled('system', 'plg_system_sendemail'))
{
	HTMLHelper::script('media/editors/tinymce/tinymce.min.js');
	HTMLHelper::script('plugins/system/plg_system_sendemail/bulksendemail.js');
}

// Load language file for plugin.
$lang = JFactory::getLanguage();
$lang->load('com_multiagency', JPATH_ADMINISTRATOR);
$lang->load('com_multiagency', JPATH_SITE);

/**
 * Attempt report plugin of TJReport
 *
 * @since  __DEPLOY_VERSION__
 */
class TjreportsModelOrganizationsenrolmentreport extends TjreportsModelReports
{
	// To hide search icon/button from report filters
	public $showSearchResetButton = -1;

	/**
	 * Constructor.
	 *
	 * @param   array  $config  An optional associative array of configuration settings.
	 *
	 * @see     JModelLegacy
	 * @since   __DEPLOY_VERSION__
	 */
	public function __construct($config = array())
	{
		Factory::getApplication()->input->set('report', 'organizationsenrolmentreport');

		$this->columns = array(
			'organizations_name' => array('table_column' => '', 'title' => 'PLG_TJREPORTS_ORGANIZATIONS_ENROLMENT_SCHOOL'),
			'name' => array('table_column' => 'u.name', 'title' => 'PLG_TJREPORTS_ORGANIZATIONS_ENROLMENT_NAME'),
			'course_id' => array('table_column' => '', 'not_show_hide' => true),
			'cstatus' => array('table_column' => 'cst.status', 'title' => 'PLG_TJREPORTS_ORGANIZATIONS_ENROLMENT_COMPLETION_STATUS'),
			'enrolstatus' => array('table_column' => '', 'title' => 'PLG_TJREPORTS_ORGANIZATIONS_ENROLMENT_STATUS'),
			'email' => array('table_column' => 'u.email', 'title' => 'PLG_TJREPORTS_ORGANIZATIONS_ENROLMENT_EMAIL', 'emailColumn' => true),
			'usergroup' => array('title' => 'PLG_TJREPORTS_ORGANIZATIONS_ENROLMENT_USER_ROLE', 'disable_sorting' => true),
			'course_title' => array('table_column' => 'c.title', 'title' => 'PLG_TJREPORTS_ORGANIZATIONS_ENROLMENT_COURSE'),
			'unenroll_course_title' => array('title' => 'PLG_TJREPORTS_ORGANIZATIONS_UNENROLMENT_COURSE', 'disable_sorting' => true)
		);

		parent::__construct($config);
	}

	/**
	 * Get client of this plugin
	 *
	 * @return array<string,mixed|string> Plugin Details
	 *
	 * @since   __DEPLOY_VERSION__
	 * */
	public function getPluginDetail()
	{
		$detail = array('client' => 'com_tjlms', 'title' => Text::_('PLG_TJREPORTS_ORGANIZATIONS_ENROLMENT_REPORT'));

		return $detail;
	}

	/**
	 * Create an array of filters
	 *
	 * @return    void
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function displayFilters()
	{
		// $userFilter   = $this->getUserFilter();
		$courseFilter = $this->getCourseFilter();

		// To get Agency dropdown list
		//~ FormHelper::addFieldPath(JPATH_ADMINISTRATOR . '/components/com_tjfields/models/fields');
		//~ $clusterList = FormHelper::loadFieldType('Cluster', false);
		//~ $clusterOptions = $clusterList->getOptionsExternally();
		
		JModelLegacy::addIncludePath(JPATH_SITE . '/components/com_multiagency/models');
		$MultiagencyModel = JModelLegacy::getInstance('Multiagency', 'MultiagencyModel', array('ignore_request' => true));
		$agencies = $MultiagencyModel->getAgencyFilter($userId);

		$groups  = HTMLHelper::_('user.groups', true);
		array_unshift($groups, HTMLHelper::_('select.option', '', Text::_('COM_TJLMS_ENROLLED_USER_ACCESS')));

		$courseStatusFilter = array("" => Text::_('PLG_TJREPORTS_ORGANIZATIONS_ENROLMENT_COURSE_STATUS'),"C" => "Completed", "I" => "Incomplete");

		$courseEnrolFilter = array("E" => "Enrolled", "NE" => "Unenrolled");

		$dispFilters = array(
			array(
				/*
				'name' => array(
					'search_type' => 'select', 'select_options' => $userFilter, 'type' => 'equal', 'searchin' => 'u.id'
				),
				*/
			),
			array(
				'course_id' => array(
					'search_type' => 'select', 'select_options' => $courseFilter, 'type' => 'equal', 'searchin' => 'c.id'
				),
				'cluster_id' => array(
					'search_type' => 'select', 'select_options' => $agencies, 'type' => 'equal', 'searchin' => 'tjc.id'
				),
				/*
				'usergroup' => array(
						'search_type' => 'select', 'select_options' => $groups, 'type' => 'equal', 'searchin' => 'ugm.group_id'
				),
				*/
				'cstatus' => array(
					'search_type' => 'select', 'select_options' => $courseStatusFilter
				),
				'enrolstatus' => array(
					'search_type' => 'select', 'select_options' => $courseEnrolFilter
				)
			)
		);

		return $dispFilters;
	}

	/**
	 * Function to get the course filter
	 *
	 * @return  array
	 *
	 * @since __DEPLOY_VERSION__
	 */
	public function getCourse()
	{
		FormHelper::addFieldPath(JPATH_ADMINISTRATOR . '/components/com_tjlms/models/fields/');
		$Courses = FormHelper::loadFieldType('courses', false);
		$Courses->__set('order', 'c.id');
		$Courses->__set('direction', ' ASC');
		$courses = $Courses->getOptionsExternally();

		$helperPath = JPATH_ADMINISTRATOR . '/components/com_tjlms/helpers/tjlms.php';
		JLoader::register('TjlmsHelper', $helperPath);
		JLoader::load('TjlmsHelper');
		$i = 0;
		$coursIds = array();

		foreach ($courses as $course)
		{
			$coursIds[] = $course->value;
		}

		return $coursIds;
	}

	/**
	 * Method to get an array of data items.
	 *
	 * @return  mixed  An array of data items on success, false on failure.
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function getItems()
	{
		$this->courseIds = $this->getCourse();

		$filters = (array) $this->getState('filters');

		if (empty($filters['course_id']))
		{
			$filters['course_id'] = $this->courseIds[0];
			$this->setState('filters', $filters);
		}

		// Add additional columns which are not part of the query
		$items = parent::getItems();

		JLoader::import('components.com_tjlms.helpers.tracking', JPATH_SITE);
		$trackingHelper = new ComtjlmstrackingHelper;

		$colToshow = $this->getState('colToshow');

		foreach ($items as &$item)
		{
			$course_id 		= $filters['course_id'];
			$assigned_user 	= $item['user_id'];

			// Get the user object.
			if (in_array('usergroup', $colToshow) )
			{
				$userGroup = $this->getOrganizationsUserGroups($item['user_id'], $item['schoolId']);
				$item['usergroup']  = $userGroup;
			}

			$progress = $trackingHelper->getCourseTrackEntry($course_id, $assigned_user);

			if (in_array('cstatus', $colToshow))
			{
				$item['cstatus'] = ' - ';

				if (isset($progress['status']))
				{
					if ($progress['status'] == 'C')
					{
						$item['cstatus'] = "Completed";
					}
					else
					{
						$item['cstatus'] = "Incomplete";
					}
				}
			}
		}

		return $items;
	}

	/**
	 * Method to get a JDatabaseQuery object for retrieving the data set from a database.
	 *
	 * @param   boolean  $countQuery  Check its count query or not
	 *
	 * @return  JDatabaseQuery  A JDatabaseQuery object to retrieve the data set.
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	protected function getListQuery($countQuery = false)
	{
		$db      = $this->_db;
		$user    = Factory::getUser();
		$filters = $this->getState('filters');
		$courseId = '';
		$colToshow = $this->getState('colToshow');

		// Check report search by enrollment status and perticular course
		if (isset($filters['enrolstatus']) && !empty($filters['enrolstatus']))
		{
			// Search by unenrolled status then remove filter course_id for parent query
			if ($filters['enrolstatus'] == "NE" && !empty($filters['course_id']))
			{
				$courseId = $filters['course_id'];
				unset($filters["course_id"]);
				$this->setState('filters', $filters);
			}
		}

		$query     = parent::getListQuery();

		// Reset the course filter by search course_id
		if (!empty($courseId))
		{
			$filters['course_id'] = $courseId;
			$this->setState('filters', $filters);
		}

		// Must have columns to get details of non linked data like completion
		$query->select(array('u.id as user_id', 'c.id as course_id', 'c.title as course_title','tjc.name as organizations_name', 'tjc.client_id as schoolId'));
		$query->select(
		array("(CASE WHEN eus.user_id !='' THEN 'Enrolled' ELSE 'Unenrolled' END ) AS enrolstatus")
		);

		$query->from('#__users AS u');

		$query->join('LEFT', $db->qn('#__tjlms_enrolled_users', 'eu') . ' ON (' .
			$db->qn('u.id') . ' = ' . $db->qn('eu.user_id') . ')');

		$query->join('LEFT', $db->qn('#__tjlms_courses', 'c') . ' ON (' . $db->qn('c.id') . ' = ' .
			$db->qn('eu.course_id') . ')');

		$query->join('LEFT', $db->qn('#__jlike_content', 'jc') . ' ON (' . $db->qn('jc.element_id') . ' = ' .
		$db->qn('eu.course_id') . ' AND ' . $db->qn('jc.element') . " = 'com_tjlms.course'" . ')');

		$query->join('LEFT', $db->qn('#__jlike_todos', 'jtodo') . ' ON (' . $db->qn('jtodo.content_id') . ' = ' .
		$db->qn('jc.id') . ' AND ' . $db->qn('jtodo.assigned_to') . ' = ' .
			$db->qn('u.id') . ')');

		$filters = (array) $this->getState('filters');

		if (isset($filters['usergroup']) && !empty($filters['usergroup']))
		{
			$query->join('INNER', $db->qn('#__user_usergroup_map', 'ugm') . ' ON (' .
			$db->qn('ugm.user_id') . ' = ' . $db->qn('u.id') . ')');
		}

		$query->join('INNER', $db->qn('#__tj_cluster_nodes', 'tjcn') . ' ON (' .
			$db->qn('u.id') . ' = ' . $db->qn('tjcn.user_id') . ')');
		$query->join('INNER', $db->qn('#__tj_clusters', 'tjc') . ' ON (' .
			$db->qn('tjcn.cluster_id') . ' = ' . $db->qn('tjc.id') . ')');

		// Get Not enrolled users of selected course
		if (isset($filters['course_id']) && !empty($filters['course_id']))
		{
			// Get enrolled status of selected course
			$enrolledStatusJoin = $db->quoteName('eus.course_id') . ' = ' . (int) $filters['course_id'];
			$query->join('LEFT', $db->qn('#__tjlms_enrolled_users', 'eus')
. ' ON (' . $db->qn('u.id') . ' = ' . $db->qn('eus.user_id') . ') AND ' . $enrolledStatusJoin
);
		}

		$query->where($db->qn('u.block') . ' = 0');

		// Code start - to display unenrolled courses

		if (in_array('unenroll_course_title', $colToshow))
		{
			$subQuery = $db->getQuery(true);
			$subQuery->select('cc.id');
			$subQuery->from($db->quoteName('#__tjlms_courses', 'cc'));
			$subQuery->join('INNER', $db->qn('#__tjlms_enrolled_users', 'euu') . ' ON (' .
				$db->qn('cc.id') . ' = ' . $db->qn('euu.course_id') . ')');
			$subQuery->where($db->quoteName('euu.user_id') . ' = ' . $db->qn('u.id'));

			$mainSubQuery = $db->getQuery(true);
			$mainSubQuery->select('GROUP_CONCAT(" ", course.title)');
			$mainSubQuery->from($db->quoteName('#__tjlms_courses', 'course'));
			$mainSubQuery->where($db->quoteName('course.id') . ' NOT IN (' . $subQuery . ')');
			$mainSubQuery->where($db->qn('course.state') . ' = 1');

			$query->select('(' . $mainSubQuery . ') AS unenroll_course_title');
		}

		// Code end

		$usersClusters = array();

		if (!$user->authorise('core.manageall', 'com_cluster'))
		{
			JModelLegacy::addIncludePath(JPATH_SITE . '/components/com_multiagency/models');
			$MultiagencyModel = JModelLegacy::getInstance('Multiagency', 'MultiagencyModel', array('ignore_request' => true));
			$agencies = $MultiagencyModel->getAllocatedAgencies($userId);
			
			foreach ($agencies as $agency)
			{
				$clients[] = $agency->id;
			}

			if (!empty($clients))
			{
				$query->where($db->qn('tjc.id') . " IN ('" . implode("','", $clients) . "')");
			}
		}

		if (isset($filters['course_id']) && !empty($filters['course_id']))
		{
			$enrolledCourseStatusJoin = $db->quoteName('cst.course_id') . ' = ' . (int) $filters['course_id'];
			$query->join('LEFT', $db->qn('#__tjlms_course_track', 'cst') . ' ON (' . $db->qn('cst.course_id') .
' = ' . $db->qn('eus.course_id') . ' AND ' . $db->qn('cst.user_id') . ' = ' . $db->qn('eu.user_id')
. ' AND ' . $db->qn('cst.course_id') . ' = ' . $filters['course_id'] . ' ) ');
		}
		else
		{
			$query->join('LEFT', $db->qn('#__tjlms_course_track', 'cst') . ' ON (' . $db->qn('cst.course_id') .
' = ' . $db->qn('eu.course_id') . ' AND ' . $db->qn('cst.user_id') . ' = ' . $db->qn('eu.user_id') . ')');
		}

		if (isset($filters['cstatus']) && !empty($filters['cstatus']))
		{
			if ($filters['cstatus'] == "I")
			{
				$query->where("(cst.status= '' OR cst.status IS NULL OR cst.status= 'I')");
			}
			elseif ($filters['cstatus'] == "C")
			{
				$query->where("cst.status='C'");
			}
		}

		if (isset($filters['enrolstatus']) && !empty($filters['enrolstatus']))
		{
			if ($filters['enrolstatus'] == "E")
			{
				$query->where("eu.user_id !=''");
			}
			elseif ($filters['enrolstatus'] == "NE")
			{
				// Get Not enrolled users of selected course
				if (isset($filters['course_id']) && !empty($filters['course_id']))
				{
					$subQueryCourse = $db->getQuery(true);
					$subQueryCourse->select('enu.user_id');
					$subQueryCourse->from($db->quoteName('#__tjlms_courses', 'enc'));
					$subQueryCourse->join('INNER', $db->qn('#__tjlms_enrolled_users', 'enu') . ' ON (' .
						$db->qn('enc.id') . ' = ' . $db->qn('enu.course_id') . ')');
					$subQueryCourse->where($db->quoteName('enc.id') . ' = ' . (int) $filters['course_id']);

					$query->where($db->qn('u.id') . ' NOT IN (' . $subQueryCourse . ')');
				}
				else
				{
					$query->where("( eu.user_id ='' OR eu.user_id IS NULL )");
				}
			}
		}

		$query->order($db->quoteName('user_id'));

		return $query;
	}

	/**
	 * Function to get the course filter
	 *
	 * @return  object
	 *
	 * @since __DEPLOY_VERSION__
	 */
	public function getCourseFilter()
	{
		$coursesFilter = array();
		FormHelper::addFieldPath(JPATH_ADMINISTRATOR . '/components/com_tjlms/models/fields/');
		$Courses = FormHelper::loadFieldType('courses', false);
		$courses = $Courses->getOptionsExternally();

		// Currently only one course is present so we are hiding default option
		$coursesFilter[] = HTMLHelper::_('select.option', '', Text::_('PLG_TJREPORTS_ORGANIZATIONS_ENROLMENT_COURSENAME'));

		if (!empty($courses))
		{
			foreach ($courses as $course)
			{
				$coursesFilter[] = HTMLHelper::_('select.option', $course->value, $course->text);
			}
		}

		return $coursesFilter;
	}

	/**
	 * Function to get the user filter
	 *
	 * @return  object
	 *
	 * @since __DEPLOY_VERSION__
	 */
	public function getUserFilter()
	{
		$db = JFactory::getDbo();
		$agencyId = array();
		$team = array();

		$user = Factory::getUser();

		if (!$user->authorise('core.manageall', 'com_cluster'))
		{
			JLoader::import("/components/com_cluster/includes/cluster", JPATH_ADMINISTRATOR);
			$clusterUserModel = ClusterFactory::model('ClusterUser', array('ignore_request' => true));
			$clusters = $clusterUserModel->getUsersClusters($user->id);

			$agencyId = array();

			JLoader::import("/components/com_subusers/includes/rbacl", JPATH_ADMINISTRATOR);

			if (!empty($clusters))
			{
				foreach ($clusters as $cluster)
				{
					if (RBACL::check($user->id, 'com_cluster', 'core.adduser', 'com_multiagency', $cluster->cluster_id))
					{
						$agencyId[] = $cluster->client_id;
					}
				}
			}
		}

		$query = $db->getQuery(true);
		$query->select('distinct(u.id), u.name');
		$query->from($db->qn('#__tjsu_users', 'su'));
		$query->join('INNER', $db->qn('#__users', 'u')
		. ' ON (' . $db->qn('u.id') . ' = ' . $db->qn('su.user_id') . ')');
		$query->where($db->qn('su.client') . " = 'com_multiagency'");
		$query->where($db->qn('u.block') . ' = 0');
		$query->order($db->escape('u.name' . ' ' . 'asc'));

		if (!$user->authorise('core.manageall', 'com_cluster'))
		{
			$query->where($db->qn('client_id') . " IN ('" . implode("','", $agencyId) . "')");
		}

		$db->setQuery($query);
		$userInfo = $db->loadObjectList();

		$userFilter[] = HTMLHelper::_('select.option', '', Text::_('COM_TJREPORTS_FILTER_SELECT_USER'));

		if (!empty($userInfo))
		{
			foreach ($userInfo as $userdata)
			{
				$userFilter[] = HTMLHelper::_('select.option', $userdata->id, $userdata->name);
			}
		}

		return $userFilter;
	}

	/**
	 * Method to get the total number of items for the data set.
	 *
	 * @return  integer  The total number of items available in the data set.
	 *
	 * @since   1.6
	 */
	public function getTotal()
	{
		// Get a storage key.
		$store = $this->getStoreId('getTotal');

		// Try to load the data from internal storage.
		if (isset($this->cache[$store]))
		{
			return $this->cache[$store];
		}

		try
		{
			// Load the total and add the total to the internal cache.
			$query = $this->getListQuery(true);
			$query->clear('select')->clear('order')->clear('limit')->clear('offset')->select('COUNT(u.id)');

			$this->cache[$store] = (int) $this->_getListCount($query);
		}
		catch (\RuntimeException $e)
		{
			$this->setError($e->getMessage());

			return false;
		}

		return $this->cache[$store];
	}

	/**
	 * Method to get user groups
	 *
	 * @param   Int  $userId    User Id
	 * @param   Int  $schoolId  school Id
	 *
	 * @return  Array
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	protected function getOrganizationsUserGroups($userId, $schoolId)
	{
		if (!$userId)
		{
			return array();
		}

		$db = JFactory::getDbo();
		$query = $db->getQuery(true);

		// Get the titles for the user groups.
		$query = $db->getQuery(true)
		->select($db->quoteName('tjro.name'))
		->from($db->quoteName('#__tjsu_users', 'tjsu'))
		->join('INNER', $db->qn('#__tjsu_roles', 'tjro') . ' ON (' .
			$db->qn('tjro.id') . ' = ' . $db->qn('tjsu.role_id') . ')')
		->where($db->quoteName('tjsu.user_id') . ' = ' . (int) $userId)
		->where($db->quoteName('tjsu.client_id') . ' = ' . (int) $schoolId)
		->where($db->quoteName('tjsu.client') . " = 'com_multiagency'");
		$db->setQuery($query);

		// Set the titles for the user groups.
		return $db->loadResult();
	}
}
