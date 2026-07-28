<?php
/**
 * @package     Com.Api
 * @subpackage  users
 * @copyright   Copyright (C) 2009-2023 Techjoomla, Techjoomla Pvt. Ltd. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access.
defined('_JEXEC') or die();

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Registry\Registry;

//$dispatcher = JDispatcher::getInstance();
PluginHelper::importPlugin('content');
/**
 * User Api.
 * Returns the user trainings (All|Upcoming|Past|Ongoing|Completed|UpcomingOngoing|TodaysEvents)
 *
 * @package  Com.Api
 *
 * @since    2.0
 */
class UsersApiResourceDashboardcertificates extends ApiResource
{
	/**
	 * Function post
	 *
	 * @return void
	 */
	public function post()
	{
		$this->plugin->setResponse("Use GET method");

		return;
	}

	/**
	 * Function to get the user trainings (All|Upcoming|Past|Ongoing|Completed|UpcomingOngoing|TodaysEvents)
	 *
	 * @return object|void User trainings on success. raise error on failure.
	 *
	 * @since   2.0
	 */

	public function get()
	{
		$result = new stdClass;
		$input  = Factory::getApplication()->input;
		$userid = Factory::getUser()->id;

		if (!empty($userid))
		{
			$layout = $input->get('layout', '', 'STRING');
			$certificateType = $input->get('certificatetype', '', 'STRING');

			// Code to get module parameters
			$module = ModuleHelper::getModule('mod_custom_tjcertificates');
			$moduleParams = new Registry($module->params);

			// Code to get certificates
			JLoader::import('components.com_tjcertificate.includes.tjcertificate', JPATH_ADMINISTRATOR);
			JLoader::import('components.com_tjcertificate.models.certificates', JPATH_SITE);
			$certificatesModel = BaseDatabaseModel::getInstance('Certificates', 'TjCertificateModel', array('ignore_request' => true));

			// Set certificate filter
			if (!empty($certificateType))
			{
				if ($certificateType == 'course')
				{
					$filterCertificateBy = 'com_tjlms.course';
				}
				elseif($certificateType == 'training')
				{
					$filterCertificateBy = 'com_jticketing.event';
				}
				elseif($certificateType == 'external')
				{
					$filterCertificateBy = 'external';
				}
				$certificatesModel->setState('filter.client', $filterCertificateBy);
			}

			// Set user filter
			$certificatesModel->setState('filter.user_id', $userid);

			// Get certificates
			$certificates = $certificatesModel->getItems();

			if(!empty($certificates))
			{
				$urlOpts  = array ();
				$urlOpts['absolute'] = true;
				$items = array();
				foreach ($certificates as $i => $item)
				{
					//$dispatcher = JDispatcher::getInstance();
					$data = Factory::getApplication()->triggerEvent('getCertificateClientData', array($item->client_id, $item->client));
					// print_r($item);
					// print_r($data);
					//$item->issued_date = JT::utilities()->getFormatedDate($data[0]->enddate);
					$item->issued_date = $item->issued_on;
					$certificateObj = TJCERT::Certificate($item->id);
					if ($item->is_external)
					{
						$item->certificateLink = $certificateObj->getUrl('',false, true);
					}
					else
					{
						$certificateLink  = $certificateObj->getDownloadUrl($urlOpts, false);
						$item->certificateLink = $certificateLink;
						$item->certificateDetailsLink = $certificateObj->getUrl('',false);
					}

					// $item->title = $data[0]->title;
					//$item->title = $data[0]->title;
					if ($layout == 'dashboard')
					{
						if($i < $moduleParams->get('displayCount'))
						{

							array_push($items, $item);
						}
					}
					else
					{
						array_push($items, $item);
					}

				}
			}
		}
		else
		{
			ApiError::raiseError(400, Text::_('PLG_API_USERS_USER_NOT_FOUND_MESSAGE'));

			return;
		}

		// Return result
		$result->result = $items;
		$this->plugin->setResponse($result);

		return;
	}
}
