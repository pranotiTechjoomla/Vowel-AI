<?php
/**
 * @version    SVN: <svn_id>
 * @package    Com_Enterprise
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2017 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later.
 */

// No direct access
defined('_JEXEC') or die;

// Access check.
if (!JFactory::getUser()->authorise('core.manage', 'com_multiagency'))
{
	throw new Exception(JText::_('JERROR_ALERTNOAUTHOR'));
}

// Include dependancies
jimport('joomla.application.component.controller');

JLoader::registerPrefix('Multiagency', JPATH_COMPONENT_ADMINISTRATOR);

$controller = JControllerLegacy::getInstance('Multiagency');
$controller->execute(JFactory::getApplication()->input->get('task'));
$controller->redirect();
