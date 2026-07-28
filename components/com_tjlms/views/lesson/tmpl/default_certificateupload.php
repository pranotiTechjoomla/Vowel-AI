<?php
/**
 * @package    Tjlms
 * @copyright  Copyright (C) 2009 - 2026 Techjoomla. All rights reserved.
 * @license    GNU GPLv2 <http://www.gnu.org/licenses/old-licenses/gpl-2.0.html>
 */

defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;

if (!empty($this->sub_format))
{
	$config                = array();
	$config['lesson_id']   = $this->lesson_id;
	$config['attempt']     = $this->attempt;
	$config['lesson_data'] = $this->lesson;
	// sourcefilename holds the raw stored JSON; source gets mangled into a storage URI when sub_format ends in '.upload'
	$config['source']      = isset($this->sourcefilename) ? $this->sourcefilename : $this->source;
	$config['params']      = isset($this->params) ? $this->params : '';

	PluginHelper::importPlugin('tjcertificateupload', $this->pluginToTrigger);
	$result = Factory::getApplication()->triggerEvent('on' . $this->pluginToTrigger . 'renderPluginHTML', array($config));

	echo $result[0];
}
