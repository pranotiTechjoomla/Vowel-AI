<?php
/**
 * @package     JMailAlerts
 * @subpackage  com_jmailalerts
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2019 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access.
defined('_JEXEC') or die('Restricted access');

/**
 * Class for custom field
 *
 * @since  1.0.0
 */
class JElementEmailalertplugins extends JElement 
{

  	var   $_name = 'Emailalertplugins';

	public function fetchElement($name, $value, &$node, $control_name)
	{

		$db = JFactory::getDBO();

		$db->setQuery("SELECT element AS value, name AS text
		 FROM #__plugins
		 WHERE folder = 'emailalerts' ");
		
		$options = $db->loadObjectList();

		return JHTML::_('select.genericlist', $options, $control_name.'['.$name.'][]', 'multiple="true" size="5"', 'value', 'text', $value);
	}
}
