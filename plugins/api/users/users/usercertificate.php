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
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Filesystem\File;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

JLoader::import('components.com_tjcertificate.includes.tjcertificate', JPATH_ADMINISTRATOR);


/**
 * User Api.
 * Returns the user certificate
 *
 * @package  Com.Api
 *
 * @since    2.0
 */
class UsersApiResourceUsercertificate extends ApiResource
{
	public $certificate = null;

	public $uniqueCertificateId = null;

	public $params = null;

	public $showSearchBox = null;

	public $contentHtml = null;

	public $item;

	public $mediaPath = null;

	public $certificateUrl = null;

	public $fileName = null;

	public $downloadPermission = null;

	public $linkedInProfileUrl = null;

	public $imagePath = null;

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
	 * Function to get the user certificate
	 *
	 * @return object|void User certificate details on success. raise error on failure.
	 *
	 * @since   2.0
	 */

	public function get()
	{
		$result = new stdClass;
		$input  = Factory::getApplication()->input;
		$userid = $input->get('userid', '', 'INT');
		$this->uniqueCertificateId = $input->get('certificate', '', 'STRING');
		$this->params = ComponentHelper::getParams('com_tjcertificate');

		if (!empty($this->uniqueCertificateId))
		{
			$certificate = TJCERT::Certificate();
			$this->certificate = $certificate::validateCertificate($this->uniqueCertificateId);
		}

		if (!$this->certificate->id)
		{
			ApiError::raiseError(500, Text::_('COM_TJCERTIFICATE_ERROR_CERTIFICATE_EXPIRED'));

			return;
		}
		elseif ($this->certificate->id)
		{
			// If certificate view is private then view is available only for certificate owner
			if (!$this->params->get('certificate_scope') && $userid != $this->certificate->getUserId())
			{
				ApiError::raiseError(500, Text::_('JERROR_ALERTNOAUTHOR'));

				return;
			}

			$this->fileName  = $this->certificate->unique_certificate_id . '.png';
			$this->mediaPath = 'media/com_tjcertificate/certificates/';
			$this->imagePath = Uri::root() . $this->mediaPath . $this->fileName . '?ver=' . md5($this->certificate->issued_on);

			$certificateUrl = 'index.php?option=com_tjcertificate&view=certificate&certificate=' . $this->certificate->unique_certificate_id;
			$this->certificateUrl = Uri::root() . substr(Route::_($certificateUrl), strlen(Uri::base(true)) + 1);
			$this->downloadPermission = $this->certificate->canDownload();

			// Get HTML
			$clientId = $this->certificate->getClientId();
			$client   = $this->certificate->getClient();
			$model = TJCERT::model('Certificate', array('ignore_request' => true));
			$this->contentHtml = $model->getCertificateProviderInfo($clientId, $client);

			//$dispatcher = JDispatcher::getInstance();
			PluginHelper::importPlugin('content');
			$result = Factory::getApplication()->triggerEvent('getCertificateClientData', array($clientId, $client));
			$result[0]->issued_date = JT::utilities()->getFormatedDate($result[0]->enddate);
			$this->item = $result[0];

			// Get Download URL
			if ($this->downloadPermission)
			{
				$this->downloadURL = $this->certificate->getDownloadUrl();
				$this->item->downloadURL = $this->downloadURL;
			}

			if ($this->params->get('linkedin_profile_btn'))
			{
				$this->linkedInProfileUrl = $this->certificate->getAddToLinkedInProfileUrl();
				$this->item->linkedInProfileUrl = $this->linkedInProfileUrl;
			}
		}

		// Return result
		$result->result = $this->item;
		$this->plugin->setResponse($result);

		return;
	}
}
