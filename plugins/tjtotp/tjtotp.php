<?php
/**
 * @package     TJ.OTP.Login
 * @subpackage  Api.tjtotp
 *
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */

// No direct access
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;

/**
 * Class for Tjtotp Api Plugin
 *
 * @since  1.0.0
 */
class PlgApiTjtotp extends ApiPlugin
{
	/**
	 * Constructor
	 *
	 * @param   string  $subject  subject
	 * @param   array   $config   config
	 *
	 * @since   1.0.0
	 */
	public function __construct($subject, $config)
	{
		parent::__construct($subject, $config);

		// Load language files
		$lang = Factory::getLanguage();
		$lang->load('plg_api_tjtotp', JPATH_ADMINISTRATOR, '', true);
		$lang->load('com_tjlogin', JPATH_SITE, '', true);

		ApiResource::addIncludePath(dirname(__FILE__) . '/tjtotp');

		// Set "totp" resource as public
		$this->setResourceAccess('totp', 'public', 'post');
	}
}
