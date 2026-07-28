<?php
/**
 * @package    PlgAuthenticationTjtotp
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2018 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later.
 */

defined('_JEXEC') || die('Access denied');

/**
 * Plugin class for installation script.
 *
 * @package  PlgAuthenticationTjtotp
 *
 * @since    1.0.2
 */
class PlgAuthenticationTjtotpInstallerScript
{
	/**
	 * Function to post flight
	 *
	 * @param   STRING  $type    type
	 *
	 * @param   ARRAY   $parent  parent
	 *
	 * @return  boolean true
	 *
	 * @since   1.0
	 *
	 */
	public function postflight($type, $parent)
	{
		// Enable plugin when installed
		if ($type == 'install')
		{
			$db = JFactory::getDbo();

			$query = $db->getQuery(true);
			$query->select($db->quoteName(array('ordering')));
			$query->from($db->quoteName('#__extensions'));
			$query->where($db->quoteName('type') . ' = ' . $db->quote('plugin'));
			$query->where($db->quoteName('folder') . ' = ' . $db->quote('authentication'));
			$query->order('ordering DESC');
			$db->setQuery($query);
			$result = $db->loadColumn();

			if (count($result) > 0)
			{
				$ordering = count($result) + 1;
				$query = $db->getQuery(true);

				// Fields to update.
				$fields = array(
					$db->quoteName('ordering') . ' = ' . $ordering
				);

				// Conditions for which records should be updated.
				$conditions = array(
					$db->quoteName('element') . ' = ' . $db->quote('tjtotp'),
					$db->quoteName('type') . ' = ' . $db->quote('plugin'),
					$db->quoteName('folder') . ' = ' . $db->quote('authentication'),
				);

				$query->update($db->quoteName('#__extensions'))->set($fields)->where($conditions);
				$db->setQuery($query);
				$db->query();
			}
		}

		return true;
	}
}
