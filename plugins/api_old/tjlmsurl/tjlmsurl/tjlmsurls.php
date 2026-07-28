<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  Menu
 *
 * @copyright   Copyright (C) 2016 - 2017 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;
jimport('joomla.plugin.plugin');
use Joomla\CMS\Factory;

/**
 * Menus Resource for Joomla Menu Plugin.
 *
 * @since  2.5
 */
class TjlmsurlApiResourceTjlmsurls extends ApiResource
{
	/**
	 * GET function fetch batches or batch based on passed param
	 *
	 * ***INPUT PARAMS***
	 * *menutype			- type of menu to get filtered items (not mandatory)
	 * *component			- assigned component of menu to get filtered items (not mandatory)
	 *
	 * @return  JSON  batch details
	 *
	 * @since  3.0
	 **/
	public function get()
	{
		$plugin   = JPluginHelper::getPlugin('api', 'tjlmsurl');
		$params   = $plugin->params;
		$urlJson  = json_decode($params);
		$urlArray = explode(',', $urlJson->tjlms_urls);

		//foreach ($urlArray as $key => $url)
		//{
		//$urlArray[$key] = $url . '&b=1';
		//}

		$data = new stdClass;
		//$data->url = $urlArray;
		$data = $urlArray;

		$this->plugin->setResponse($data);
	}
}