<?php
/**
 * @package     Multiagency
 * @subpackage  multiagency
 *
 * @copyright   Copyright (C) 2009 - 2019 Techjoomla. All rights reserved.
 * @license     http:/www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */

// No direct access
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Response\JsonResponse;
use Joomla\CMS\Session\Session;

defined('_JEXEC') or die('Restricted access');

/**
 * Controller for list of enrollment
 *
 * @package  Multiagency
 *
 * @since    __DEPLOY_VERSION__
 */
class MultiagencyControllerEnrollments extends MultiagencyController
{
	/**
	 * Method to get a model object, loading it if required.
	 *
	 * @param   string  $name    The model name. Optional.
	 * @param   string  $prefix  The class prefix. Optional.
	 * @param   array   $config  Configuration array for model. Optional.
	 *
	 * @return  \JModelLegacy|boolean  Model object on success; otherwise false on failure.
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function &getModel($name = 'Enrollment', $prefix = 'MultiagencyModel', $config = array())
	{
		return parent::getModel($name, $prefix, array('ignore_request' => true));
	}

	/**
	 * Method to enroll users
	 *
	 * @return  string  A JSON response
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function enrolluser()
	{
		$app = Factory::getApplication();

		if (!Session::checkToken())
		{
			echo new JsonResponse(null, Text::_('JINVALID_TOKEN_NOTICE'), true);
			$app->close();
		}

		$cId            = $app->input->get('cid', array(), 'ARRAY');

		$planId            = $app->input->getInt('plan_id');
		$licenceId            = $app->input->getInt('licence_id');

		$selectedCourse = $app->input->get('selectedcourse', '', 'array');
		$notifyUser = ($app->input->get('notify_user_enroll', '', 'INT')) ? $app->input->get('notify_user_enroll', '', 'INT') : 0;

		$model = $this->getModel('enrollments', 'MultiagencyModel');

		JLoader::import('components.com_tjlms.models.enrolment', JPATH_SITE);
		$EnrollModel = JModelLegacy::getInstance('Enrolment', 'TjlmsModel', array('ignore_request' => true));
		$loggedInUser = Factory::getUser()->id;
		$success      =	$failed = 0;
		$selfEnrl     = 0;

		if (!empty($selectedCourse))
		{
			// Enrollment from manage enrollment view.
			foreach ($selectedCourse as $key => $courseId)
			{
				$nonEnrolledUsers = $EnrollModel->getNonEnrolledUsers($cId, $courseId);

				if (empty($nonEnrolledUsers))
				{
					echo new JsonResponse(null, Text::printf('COM_MULTIAGENCY_ENROLLMENT_EMPTY_USERS'), true);
					$app->close();
				}

				foreach ($nonEnrolledUsers as $userId)
				{
					foreach ($allowedEnrollments as $allowedEnrollment)
					{
						if ($allowedEnrollment->status != "true")
						{
							echo new JsonResponse(null, Text::printf('COM_MULTIAGENCY_ENROLLMENT_LICENCE_EXPIRED'), true);
							$app->close();
						}
					}

					$data                = array();
					$data['user_id']     = (int) $userId;
					$data['course_id']   = (int) $courseId;
					$data['notify_user'] = $notifyUser;
					$data['enrollView']  = 1;
					$data['licence_id']  = $licenceId;

					if (!$model->userEnrollment($data))
					{
						$app->enqueueMessage($model->getError());
						$failed++;
					}
					else
					{
						$success++;

						if ($data['user_id'] == $loggedInUser)
						{
							$selfEnrl = 1;
						}
					}
				}
			}
		}

		if ($success)
		{
			if ($selfEnrl == 1)
			{
				$success--;
				$msg = Text::sprintf('COM_MULTIAGENCY_COURSE_ENROLL_SUCCESS_ADMIN_USERS', $success);
			}
			else
			{
				$msg = Text::sprintf('COM_MULTIAGENCY_COURSE_ENROLL_SUCCESS', $success);
			}

			echo new JsonResponse(null, $msg);
			$app->close();
		}

		echo new JsonResponse(null, Text::sprintf('COM_MULTIAGENCY_COURSE_ENROLL_FAILED', $failed), true);
		$app->close();
	}
}
