<?php
/**
 * @version    SVN: <svn_id>
 * @package    Com_Multiagency
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2017 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later.
 */

defined('_JEXEC') or die;

// Include dependancies
jimport('joomla.application.component.controller');

JLoader::registerPrefix('Multiagency', JPATH_COMPONENT);
JLoader::register('MultiagencyController', JPATH_COMPONENT . '/controller.php');

require_once JPATH_SITE . '/media/com_multiagency/js/load_js.php';

// Execute the task.
$controller = JControllerLegacy::getInstance('Multiagency');
$controller->execute(JFactory::getApplication()->input->get('task'));
$controller->redirect();
