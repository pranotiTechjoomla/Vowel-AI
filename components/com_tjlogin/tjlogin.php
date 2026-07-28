<?php
/**
 * @version    CVS: 1.0.0
 * @package    Com_Tjlogin
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */

defined('_JEXEC') or die;

use \Joomla\CMS\Factory;
use \Joomla\CMS\MVC\Controller\BaseController;

// Include dependancies
jimport('joomla.application.component.controller');

JLoader::registerPrefix('Tjlogin', JPATH_COMPONENT);
JLoader::register('TjloginController', JPATH_COMPONENT . '/controller.php');
JLoader::register('TjloginHelpersTjlogin', __DIR__ . '/helpers/tjlogin.php');
JLoader::register('TjloginHelperRoute', JPATH_COMPONENT . '/helpers/route.php');

// Execute the task.
$controller = BaseController::getInstance('Tjlogin');
$controller->execute(Factory::getApplication()->input->get('task'));
$controller->redirect();
