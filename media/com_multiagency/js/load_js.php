<?php
/**
 * @package     JGive
 * @subpackage  com_jgive
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2019 Techjoomla. All rights reserved.
 * @license     http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */

// No direct access
defined('_JEXEC') or die('Restricted access');

$doc = JFactory::getDocument();

// Add Javascript vars in array
$doc->addScriptOptions('tjleadership', array());

// Load JS files
//~ JHtml::script(JUri::root() . '/media/com_multiagency/js/user.js');
JHtml::script(JUri::root() . '/media/com_multiagency/js/multiagencies.js');
//~ JHtml::script(JUri::root() . '/media/com_multiagency/js/licence.js');
JHtml::script(Juri::root() . '/media/com_multiagency/js/services/base.js');
JHtml::script(Juri::root() . '/media/com_multiagency/js/services/import.js');
JHtml::script(Juri::root() . '/media/com_multiagency/js/ui/enrollment.js');
JHtml::script(Juri::root() . '/media/com_multiagency/js/ui/import.js');
