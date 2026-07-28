<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  mod_version
 *
 * @copyright   Copyright (C) 2005 - 2016 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

JLoader::register('ModLogoutlinkHelper', __DIR__ . '/helper.php');

require JModuleHelper::getLayoutPath('mod_logoutlink', $params->get('layout', 'default'));
