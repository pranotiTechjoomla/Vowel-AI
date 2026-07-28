<?php
/**
 * @package     Multiagency
 * @subpackage  com_multiagency
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die();

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Component\ComponentHelper;

FormHelper::loadFieldClass('list');

/**
 * Supports an HTML select list of courses
 *
 * @since  __DEPLOY_VERSION__
 */
class JFormFieldAgencies extends JFormFieldList
{
	/**
	 * The form field type.
	 *
	 * @var     string
	 * @since   __DEPLOY_VERSION__
	 */
	protected $type = 'courses';

	/**
	 * Fiedd to decide if options are being loaded externally and from xml
	 *
	 * @var     integer
	 * @since   __DEPLOY_VERSION__
	 */
	protected $loadExternally = 0;

	/**
	 * Method to get a list of options for a list input.
	 *
	 * @return  array       An array of HTMLHelper options.
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	protected function getOptions()
	{
		$db = Factory::getDbo();
		$user = Factory::getUser();
		$query = $db->getQuery(true);
		$params = ComponentHelper::getParams('com_multiagency');
		$roleId = $params->get('agency_manager_role');

		$canManageAllAgencyUser = $user->authorise('core.manage.all.agency.user', 'com_multiagency');

		// Select the required fields from the table.
		$query->select('DISTINCT tjsu.client_id as id, c.name as title');
		
		$query->from('`#__tjsu_users` AS tjsu');
		$query->join('INNER', $db->quoteName('#__tj_clusters', 'c') . ' ON (' . $db->quoteName('c.id') . ' = ' . $db->qn('tjsu.client_id') . ')');
		$query->Where($db->qn('c.state') . '=' . 1);
		$query->Where($db->qn('tjsu.role_id') . '=' . (int) $roleId);
		$query->Where($db->qn('c.client') . '= "com_multiagency"');
		
		if (!$canManageAllAgencyUser)
		{
			$query->Where($db->qn('tjsu.user_id') . '=' . (int) $user->id);
		}

		$query->order($db->escape('c.name ASC'));
		$db->setQuery($query);

		// Get all countries.
		$agencies = $db->loadObjectList();

		$options = array();
		$options[] = HTMLHelper::_('select.option', "", Text::_('COM_MULTIAGENCY_SELECT'));

		foreach ($agencies as $agency)
		{
			$options[] = HTMLHelper::_('select.option', $agency->id, $agency->title);
		}

		if (!$this->loadExternally)
		{
			// Merge any additional options in the XML definition.
			$options = array_merge(parent::getOptions(), $options);
		}

		return $options;
	}

	/**
	 * Method to get a list of options for a list input externally and not from xml.
	 *
	 * @return  array       An array of HTMLHelper options.
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function getOptionsExternally()
	{
		$this->loadExternally = 1;

		return $this->getOptions();
	}
}
