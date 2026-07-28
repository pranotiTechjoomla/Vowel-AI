<?php
/**
 * @package     Multiagency
 * @subpackage  multiagency
 *
 * @copyright   Copyright (C) 2009 - 2019 Techjoomla. All rights reserved.
 * @license     http:/www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */

// No direct access
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Language\Text;

JLoader::import('com_tjlms.models.enrolment', JPATH_SITE . '/components');
use Joomla\CMS\Component\ComponentHelper;

/**
 * List model for enrollment
 *
 * @package  Multiagency
 *
 * @since    __DEPLOY_VERSION__
 */
class MultiagencyModelEnrollments extends TjlmsModelEnrolment
{
	/**
	 * Constructor.
	 *
	 * @param   array  $config  An optional associative array of configuration settings.
	 *
	 * @see        JController
	 * @since      __DEPLOY_VERSION__
	 */
	public function __construct($config = array())
	{
		if (empty($config['filter_fields']))
		{
			$config['filter_fields'] = array(
			'title', 'b.title','subuserfilter',
			'total_seats', 'a.total_seats'
			);
		}

		parent::__construct($config);
	}

	/**
	 * Build an SQL query to load the list data.
	 *
	 * @return   JDatabaseQuery
	 *
	 * @since    __DEPLOY_VERSION__
	 */
	protected function getListQuery()
	{
		$input    = JFactory::getApplication()->input;
		$licenseId = $input->get('licence_id', '0', 'INT');

		// Get agency data
		BaseDatabaseModel::addIncludePath(JPATH_SITE . '/components/com_multiagency/models/licenceform.php');
		$licenseModel = BaseDatabaseModel::getInstance('LicenceForm', 'MultiagencyModel');
		$licenseData = $licenseModel->getData($licenseId);
		$agencyId = $licenseData->multiagency_id;
		
		$params = ComponentHelper::getParams('com_multiagency');
		$agencyMangerRoleId = $params->get('agency_user_role');

		$db    = $this->getDbo();
		$query = $db->getQuery(true);
		$query->select($this->getState('list.select', 'distinct(subusers.user_id), u.name, u.id as user_id, u.email,u.block, role.name as rolename, u.username'));
		$query->from($db->quoteName('#__tjsu_users', 'subusers'));
		$query->join('left', $db->quoteName('#__users', 'u') . ' ON (' . $db->quoteName('u.id') . ' = ' . $db->qn('subusers.user_id') . ')');
		$query->join('left', $db->quoteName('#__tjsu_roles', 'role') . ' ON (' . $db->quoteName('role.id') . ' = ' . $db->qn('subusers.role_id') . ')');
		$query->where($db->qn('u.block') . ' = 0');
		$query->where($db->qn('subusers.client') . " = 'com_multiagency'");
		$query->where($db->qn('role.id') . ' = ' . (int) $agencyMangerRoleId);

		JLoader::register('TjlmsModelenrolment', JPATH_SITE . '/components/com_tjlms/models/enrolment.php');
		$model = new TjlmsModelenrolment;

		$licenseType = $licenseData->type;

		if ($licenseType == 'all')
		{
			$model->setState('com_tjlms' . '.filter.course_type', 1);
			$courseIds = $this->getState('filter.selectedcourse');
		}
		else
		{
			$courseIds = $licenseData->course_id;
		}

		$enrolledUsers = $model->getCourseEnrolledUsers($courseIds);

		if (!empty($enrolledUsers))
		{
			$query->where($db->qn('subusers.user_id') . 'NOT IN (' . implode(',', $db->q($enrolledUsers)) . ')');
		}

		// Filter by search in title
		$search = $this->getState('filter.search');

		if (!empty($search))
		{
			if (stripos($search, 'id:') === 0)
			{
				$query->where('a.id = ' . (int) substr($search, 3));
			}
			else
			{
				$search = $db->Quote('%' . $db->escape($search, true) . '%');
				$query->where($db->quoteName('u.name') . ' LIKE ' . $search);
				$query->where('(u.name LIKE ' . $search . ' OR ' . ' u.email LIKE ' . $search . ')');
			}
		}

		$agencies = $this->getState('filter.agencies');

		if (!empty($agencyId))
		{
			$query->where($db->qn('subusers.client_id') . ' = ' . $db->quote($agencyId));
		}

		// Add the list ordering clause.
		$orderCol  = $this->state->get('list.ordering');
		$orderDirn = $this->state->get('list.direction');

		if ($orderCol && $orderDirn)
		{
			//~ $query->order($db->escape($orderCol . ' ' . $orderDirn));
		}

		return $query;
	}
	
	/**
	 * Method to enroll to users
	 *
	 * @param   array  $selectedCourse  courses ids
	 * @param   array  $uId             Users ids
	 *
	 * @return mixed
	 */
	public function userEnrollment($data)
	{
		// Check course is not empty
		if (!empty($data['course_id']) && !empty($data['user_id']))
		{
			JModelLegacy::addIncludePath(JPATH_SITE . '/components/com_multiagency/models/licenceform.php');
			$licenseModel = JModelLegacy::getInstance('LicenceForm', 'MultiagencyModel');
			$licenseData = $licenseModel->getData($data['licence_id']);
			$licenseType = $licenseData->type;
			$agencyId = $licenseData->multiagency_id;
			
			if ($licenseData->total_seats == $licenseData->used_seats)
			{
				$msg = JText::_('Failed Enrollments');
				$this->setError($msg);

				return false;
			}

			JLoader::register('TjlmsCoursesHelper', JPATH_SITE . '/components/com_tjlms/helpers/courses.php');
			$lmscourseHelper = new TjlmsCoursesHelper;
			JLoader::register('TjlmsModelenrolment', JPATH_SITE . '/components/com_tjlms/models/enrolment.php');
			$tjlmsEnrolmentModel = new TjlmsModelenrolment;

			// Load agency helper file
			$path = JPATH_SITE . '/components/com_multiagency/helpers/multiagency.php';

			if (!class_exists('MultiagencyFrontendHelpers'))
			{
				// Require_once $path;
				JLoader::register('MultiagencyFrontendHelpers', $path);
				JLoader::load('MultiagencyFrontendHelpers');
			}

			$MultiagencyFrontendHelpers = new MultiagencyFrontendHelpers;
			JModelLegacy::addIncludePath(JPATH_BASE . '/components/com_multiagency/model');
			$licencesModel = JModelLegacy::getInstance('Licences', 'MultiagencyModel');

			$type = 'success';
			$success = $failed = 0;

			// Check license active or not
			//~ if (!$licencesModel->isValidLicense($data['licence_id']))
			//~ {
				//~ $msg = JText::sprintf('JERROR_ALERTNOAUTHOR', $failed);
				//~ $this->setError($msg);

				//~ return false;
			//~ }

			//~ if (!$MultiagencyFrontendHelpers->checkMultiagencyUser($data['user_id'], $agencyId))
			//~ {
				//~ $msg = JText::sprintf('JERROR_ALERTNOAUTHOR', $failed);
				//~ $this->setError($msg);

				//~ return false;
			//~ }

			if (!$tjlmsEnrolmentModel->userEnrollment($data))
			{
				return false;
			}
			else
			{
				// Update end_time of tjlms_enrollment
				$lmscourseHelper->updateCourseEnrolledParams((int) $data['course_id'], $data['user_id'], $licenseData->end_date, 'end_time');
			}

			// Update course count
			
			JPluginHelper::importPlugin('system');

			if ($licenseType == 'all')
			{
				$course = 0;
			}
			else
			{
				$course = $data['course_id'];
			}

			Factory::getApplication()->triggerEvent('onAfterAgencyEnrol', array(
														$data['user_id'],
														$course,
														$data['licence_id'],
														$licenseData->multiagency_id
													)
						);

			return true;
		}
		else
		{
			$msg = JText::_('COM_MULTIAGENCY_NO_COURSE_SELECTED');
			$this->setError($msg);

			return false;
		}
	}
}
