<?php
/**
 * @package     Multiagency
 * @subpackage  com_multiagency
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access.
defined('_JEXEC') or die();

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Form\FormHelper;

FormHelper::loadFieldClass('list');

/**
 * Supports an HTML select list of users
 *
 * @since  __DEPLOY_VERSION__
 */
class JFormFieldUsers extends JFormFieldList
{
	/**
	 * The form field type.
	 *
	 * @var   string
	 * @since __DEPLOY_VERSION__
	 */
	protected $type = 'users';

	/**
	 * Method to get a list of options for a list input.
	 *
	 * @return	array  An array of JHtml options.
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	protected function getOptions()
	{
		$db = Factory::getDbo();
		$query = $db->getQuery(true);

		// Select the required fields from the table.
		$query->select('a.id, a.name');
		$query->from('`#__users` AS a');
		$query->order($db->escape('a.id ASC'));
		$query->where($db->qn('a.block') . ' = 0');

		$db->setQuery($query);

		// Get all users.
		$allUsers = $db->loadObjectList();

		$options = array();

		$options[] = HTMLHelper::_('select.option', '', Text::_('COM_MULTIAGENCY_FILTER_USERS'));

		foreach ($allUsers as $a)
		{
			$options[] = HTMLHelper::_('select.option', $a->id, $a->name);
		}

		return $options;
	}
}
