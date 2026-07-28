<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  mod_version
 *
 * @copyright   Copyright (C) 2005 - 2016 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;
$jinput = JFactory::getApplication()->input;
$option = $jinput->get('option', '');
if($option != 'com_cpanel'){
	//return null;
}
JLoader::register('ModCoursegraphHelper', __DIR__ . '/helper.php');

$data = ModCoursegraphHelper::getData($params);

require JModuleHelper::getLayoutPath('mod_coursegraph', $params->get('layout', 'default'));
