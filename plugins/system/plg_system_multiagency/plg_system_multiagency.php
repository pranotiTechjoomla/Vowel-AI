<?php
/**
 * @version    SVN: <svn_id>
 * @package    Plg_System_Tjlms
 * @copyright  Copyright (C) 2005 - 2014. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 * Shika is free software. This version may have been modified pursuant
 * to the GNU General Public License, and as distributed it includes or
 * is derivative of works licensed under the GNU General Public License or
 * other free or open source software licenses.
 */

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Component\ComponentHelper;

jimport('joomla.filesystem.file');
jimport('joomla.html.parameter');
jimport('joomla.plugin.plugin');
jimport('joomla.application.component.helper');


// Load language file for plugin.
$lang = JFactory::getLanguage();
$lang->load('plg_system_multiagency', JPATH_ADMINISTRATOR);
$lang->load('com_tjlms', JPATH_SITE);

/**
 * Methods supporting a list of Tjlms action.
 *
 * @since  1.0.0
 */
class PlgSystemplg_System_Multiagency extends JPlugin
{
	/**
	 * Function used as a trigger after user successfully enrolled  for a course.
	 *
	 * @param   INT  $actorId      user has been enrolled
	 * @param   INT  $state        Enrollment state
	 * @param   INT  $courseId     course ID
	 * @param   INT  $enrolledBy   user who enrolled the actor
	 * @param   INT  $notify_user  send notification or Not
	 *
	 * @return  boolean true or false
	 *
	 * @since  1.0.0
	 */
	public function onAfterCourseEnroll($actorId, $state, $courseId, $enrolledBy, $notify_user = 1)
	{
		if ($enrolledBy)
		{
			$userId = JFactory::getUser()->id;
			$db = JFactory::getDbo();
			$query = $db->getQuery(true);

			$query->UPDATE($db->quoteName('#__tjmultiagency_licences'));
			$query->SET($db->quoteName('used_seats') . '=' . $db->quoteName('used_seats') . '+ 1');
			$query->WHERE($db->quoteName('course_id') . '=' . $courseId);
			$query->WHERE($db->quoteName('multiagency_id') . '= (' . ("select id from #__tjmultiagency_multiagency where manager_id =" . $userId) . ')');

			$db->setQuery($query);
			//~ $db->execute();

			return true;
		}

		return false;
	}

	/**
	 * Function is triggered when enrollements are deleted from manageenrollments
	 *
	 * @param   INT  $enrolmentIds      array of primary keys of the enrolment table
	 * @param   INT  $enrolmentDetails  array([enrolmentid]= object(course_id,user_id))
	 *
	 * @return  boolean true or false
	 *
	 * @since  1.0.0
	 */
	public function onAfterEnrolementsDelete($enrolmentIds, $enrolmentDetails)
	{
		// Blank
	}

	/**
	 * Function is triggered when agency is create
	 *
	 * @param   INT  $agencyId  Agency Id
	 *
	 * @return  null
	 *
	 * @since  __DEPLOY_VERSION__
	 */
	public function onAfterCreateAgency($agencyId)
	{
		if (!ComponentHelper::getComponent('com_cluster', true)->enabled)
		{
			return false;
		}
		
		if (!ComponentHelper::getComponent('com_subusers', true)->enabled)
		{
			return false;
		}

		JLoader::import("/components/com_cluster/includes/cluster", JPATH_ADMINISTRATOR);

		$ClusterModel = ClusterFactory::model('Cluster');
		$clusterInfo  = $ClusterModel::getClusterByClient('com_multiagency', $agencyId);
		$clusterData  = array();

		BaseDatabaseModel::addIncludePath(JPATH_SITE . '/components/com_multiagency/models');
		$MultiagencyModel = BaseDatabaseModel::getInstance('MultiagencyForm', 'MultiagencyModel', array('ignore_request' => true));
		$agencyData       = $MultiagencyModel->getData($agencyId);

		if (!empty($clusterInfo->id))
		{
			$clusterData['id'] = $clusterInfo->id;
		}

		// Create cluster or edit cluster if user change school name it should change cluster name and description also.
		$clusterData['client']      = 'com_multiagency';
		$clusterData['client_id']   = $agencyId;
		$clusterData['name']        = $agencyData->title;
		$clusterData['description'] = $agencyData->title;
		$clusterData['state']       = (int) 1;

		if ($ClusterModel->save($clusterData))
		{
			Table::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_subusers/tables');
			$subusersTable = Table::getInstance('user', 'SubusersTable');

			$params = ComponentHelper::getParams('com_multiagency');
			$agencyMangerRoleId = $params->get('agency_manager_role');

			$subuserdata = new stdClass;
			$subuserdata->id = '';
			$subuserdata->client_id = $agencyId;
			$subuserdata->client = 'com_multiagency';
			$subuserdata->user_id = $agencyData->manager_id;
			$subuserdata->role_id = $agencyMangerRoleId;
			$subuserdata->created_by = $user->id;

			$subdata = (array) $subuserdata;

			return $subusersTable->save($subdata);
		}
		
	}

	/**
	 * Check user exist in joomla.
	 *
	 * @param   integer  $userId         login user id.
	 * @param   integer  $multiAgencyId  Agency Id
	 *
	 * @return  boolean  true on success
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function assignUser($userId, $multiAgencyId, $roleId = 0)
	{
		if (!ComponentHelper::getComponent('com_cluster', true)->enabled)
		{
			return false;
		}
		
		if (!ComponentHelper::getComponent('com_subusers', true)->enabled)
		{
			return false;
		}

		if ($userId)
		{	
			$user = Factory::getUser();
			$app  = Factory::getApplication();
			$params = ComponentHelper::getParams('com_multiagency');

			if ($app->isSite())
			{
				$managerRoleId = $params->get('agency_manager_role');

				Table::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_subusers/tables');
				$tjsuUser = Table::getInstance('user', 'SubusersTable');
				$tjsuUser->load(array('client_id' => $multiAgencyId, 'user_id' => $user->id, 'role_id' => $managerRoleId));

				$canManageAllAgencyUser = $user->authorise('core.manage.all.agency.user', 'com_multiagency');

				if ((!$canManageAllAgencyUser) && !empty($tjsuUser->user_id) && ($user->id != $tjsuUser->user_id))
				{
					return false;
				}
			}

			Table::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_subusers/tables');
			$subuserTable = Table::getInstance('user', 'SubusersTable');
			$subuserTable->load(array('user_id' => $userId, 'client_id' => $multiAgencyId, 'client' => 'com_multiagency'));

			if ($subuserTable->id)
			{
				return false;
			}
			
			$user = Factory::getUser();
			Table::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_cluster/tables');
			$clusterTable = Table::getInstance('Clusters', 'ClusterTable');
			$clusterTable->load(array('client_id' => $multiAgencyId, 'client' => 'com_multiagency'));

			$userdata = new stdClass;
			$userdata->id = '';
			$userdata->cluster_id = $clusterTable->id;
			$userdata->user_id = $userId;
			$userdata->created_by = $user->id;

			$data = (array) $userdata;

			$clusterUserTable = Table::getInstance('ClusterUsers', 'ClusterTable');

			if ($clusterUserTable->save($data))
			{
				Table::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_subusers/tables');
				$subusersTable = Table::getInstance('user', 'SubusersTable');

				if (!$roleId)
				{
					$roleId = $params->get('agency_user_role');
				}

				$subuserdata = new stdClass;
				$subuserdata->id = '';
				$subuserdata->client_id = $multiAgencyId;
				$subuserdata->client = 'com_multiagency';
				$subuserdata->user_id = $userId;
				$subuserdata->role_id = $roleId;
				$subuserdata->created_by = $user->id;

				$subdata = (array) $subuserdata;

				return $subusersTable->save($subdata);
			}
		}
	}

	/**
	 * Check user Assigned in joomla.
	 *
	 * @param   string   $useremail  login user email.
	 * @param   integer  $managerId  login manager id.
	 *
	 * @return  int  Return user id.
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function checkUserAssigned($userId, $multiagencyId, $roleId)
	{
		if ($useremail)
		{
			$db = JFactory::getDbo();
			$query = $db->getQuery(true);

			$query->select($db->qn(array('b.id')));
			$query->from($db->qn('#__users', 'a'));

			$query->join('INNER', $db->qn('#__tjsu_users', 'b') .
			' ON (' . $db->qn('a.id') . ' = ' . $db->qn('b.user_id') . ' AND ' . $db->qn('b.client') . ' = "com_multiagency" )');

			$query->join('INNER', $db->qn('#__tjmultiagency_multiagency', 'c') . ' ON (' . $db->qn('b.client_id') . ' = ' . $db->qn('c.id') . ')');

			$query->join('INNER', $db->qn('#__tjsu_roles', 'r') .
			' ON (' . $db->qn('r.id') . ' = ' . $db->qn('b.role_id') . ' )');
			
			$query->where($db->qn('b.client_id') . ' = ' . (int) $multiagencyId);
			$query->where($db->qn('r.id') . ' = ' . (int) $roleId);
			$query->where($db->qn('b.user_id') . ' = ' . (int) $userId);

			return $db->loadResult();
		}
	}
	
	/**
	 * Function used as a trigger after user successfully enrolled  for a course.
	 *
	 * @param   INT  $actorId          user has been enrolled
	 * @param   INT  $courseId         Course id
	 * @param   INT  $licenseId        License ID
	 * @param   INT  $agencyId         Agency Id
	 * @param   INT  $enrollmentCount  Enrollment count
	 *
	 * @return  boolean true or false
	 *
	 * @since  __DEPLOY_VERSION__
	 */
	public function onAfterAgencyEnrol($actorId, $courseId, $licenseId, $agencyId)
	{
		if ($licenseId && $agencyId)
		{
			$userId = Factory::getUser()->id;
			$db = Factory::getDbo();
			$query = $db->getQuery(true);

			$query->UPDATE($db->quoteName('#__tjmultiagency_licences'));
			$query->SET($db->quoteName('used_seats') . '=' . $db->quoteName('used_seats') . '+ 1' );
			$query->WHERE($db->quoteName('course_id') . '=' . $courseId);
			$query->WHERE($db->quoteName('id') . '=' . $licenseId);
			$query->WHERE($db->quoteName('multiagency_id') . '=' . $agencyId);

			$db->setQuery($query);
			$db->execute();

			return true;
		}

		return false;
	}
}
