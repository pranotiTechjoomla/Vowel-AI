<?php
/**
 * @package     Joomla.API.Plugin
 * @subpackage  com_tjlms-API
 *
 * @copyright   Copyright (C) 2005 - 2014 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die( 'Restricted access' );

use Joomla\CMS\Factory;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Filesystem\File;

jimport('joomla.plugin.plugin');
jimport('joomla.user.helper');

/**
 * API Plugin
 *
 * @package     Joomla_API_Plugin
 * @subpackage  com_tjlms-API-EnrollUser
 * @since       1.0
 */
class LmsApiResourceEnroll extends ApiResource
{
	/**
	 * API Plugin for post method
	 *
	 * @return  avoid.
	 */
	public function post()
	{
		$input          = Factory::getApplication()->input;
		$data           = array();
		$result         = new stdClass;
		$result->result = new stdClass;

		$lmsparams     = ComponentHelper::getParams('com_tjlms');
		$adminApproval = $lmsparams->get('admin_approval', '0', 'INT');

		$data['course_id']   = $input->get('course_id', 0, 'int');
		$data['user_id']     = $input->get('user_id', (int) $this->plugin->get('user')->id, 'int');
		$data['state']       = !empty($adminApproval) ? '0' : '1';
		$data['start_date']  = $input->get('start_date', '0', 'string');
		$data['due_date']    = $input->get('due_date', '0', 'string');
		$data['notify_user']   = $input->get('notify_user', 0, 'int');
		$data['enrolled_by'] = $input->get('enrolled_by_id', $this->plugin->get('user')->id, 'INT');

		if (empty($data['course_id']))
		{
			ApiError::raiseError("400", Text::_('PLG_API_TJLMS_REQUIRED_COURSE_DATA_EMPTY_MESSAGE'), 'APIValidationException');
		}

		$db = Factory::getDBO();
		Table::addIncludePath(JPATH_ROOT . '/administrator/components/com_tjlms/tables');
		$courseTableObj = Table::getInstance('Course', 'TjlmsTable', array('dbo', $db));
		$courseTableObj->load(array('id' => $data['course_id']));

		if (!$courseTableObj->id || $courseTableObj->state != 1 || $courseTableObj->type)
		{
			ApiError::raiseError("400", Text::_('PLG_API_TJLMS_COURSE_IS_UNPUBLISH'), 'APIValidationException');
		}

		JLoader::import('components.com_tjlms.models.enrolment', JPATH_SITE);
		$model  = BaseDatabaseModel::getInstance('enrolment', 'TjlmsModel');
		
		if ($model->userEnrollment($data))
		{	
			// print_r($data);
			// die;
			$enrollTableObj = Table::getInstance('Enrolledusers', 'TjlmsTable', array('dbo', $db));
			$enrollTableObj->load(array('user_id' => $data['user_id'], 'course_id' => $data['course_id']));

			$data['enrollment_id'] = $enrollTableObj->id;
			$data['user_id']       = $enrollTableObj->user_id;
			$data['course_id']     = $enrollTableObj->course_id;
			$data['state']         = $enrollTableObj->state;
			$data['enrolled_by']   = $enrollTableObj->enrolled_by;

			$result->result = $data;
			$this->plugin->setResponse($result);
			
			/* Rahul did this change */
			JLoader::register('TjlmsModelCourse', JPATH_ROOT . '/components/com_tjlms/models/course.php');

			$courseModel = BaseDatabaseModel::getInstance('Course', 'TjlmsModel', ['ignore_request' => true]);

			// Compatibility for both getItem() and getData()
			$courseData = method_exists($courseModel, 'getItem')
				? $courseModel->getItem($data['course_id'])
				: $courseModel->getData($data['course_id']);

			$courseTitle = isset($courseData->title) ? $courseData->title : "";

			$path = JPATH_SITE . '/components/com_tjlms/helpers/main.php';

			if (File::exists($path))
			{
				if (!class_exists('comtjlmsHelper'))
				{
						JLoader::register('comtjlmsHelper', $path);
						JLoader::load('comtjlmsHelper');
				}

				$comtjlmsHelperObj	= new comtjlmsHelper;
				$comtjlmsHelperObj->addActivity($data['user_id'],            // actor_id
					"MOBILE_ENROLL",    // action
					0,                  // parent_id
					$courseTitle,       // element_title
					$courseId,          // element_id
					"",                 // element_url
					""                  // params
					);
			}
			/* Enf of change */

			return $result;
		}

		ApiError::raiseError("400", $model->getError());
	}
}
