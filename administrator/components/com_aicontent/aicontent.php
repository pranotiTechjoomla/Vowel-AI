<?php
defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\BaseController;

$controller = BaseController::getInstance('Aicontent');
$controller->execute(JFactory::getApplication()->input->get('task'));
$controller->redirect();
