<?php
/**
 * @package     Multiagency
 * @subpackage  com_multiagency
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Model\ListModel;

/**
 * Methods supporting a list of Subusers records.
 *
 * @since  __DEPLOY_VERSION__
 */
class MultiagencyModelUsers extends ListModel
{
	/**
	 * Constructor.
	 *
	 * @param   array  $config  An optional associative array of configuration settings.
	 *
	 * @see        JController
	 * @since      __DEPLOY_VERSION__
	 */
	public function __construct($config = array())
	{
		if (empty($config['filter_fields']))
		{
			$config['filter_fields'] = array(
				'id', 'a.id',
				'email', 'a.email',
				'username', 'a.username',
				'state', 'b.state',
				'title', 'm.title',
				'role_name', 'r.name'
			);
		}

		parent::__construct($config);
	}

	/**
	 * Method to auto-populate the model state.
	 *
	 * Note. Calling getState in this method will result in recursion.
	 *
	 * @param   string  $ordering   Elements order
	 * @param   string  $direction  Order direction
	 *
	 * @return void
	 *
	 * @throws Exception
	 *
	 * @since  __DEPLOY_VERSION__
	 */
	protected function populateState($ordering = 'a.id', $direction = 'DESC')
	{
		// Initialise variables.
		$app = Factory::getApplication();

		$this->setState('filter.search', $this->getUserStateFromRequest($this->context . '.filter.search', 'filter_search', '', 'string'));
		$params = ComponentHelper::getParams('com_multiagency');
		$this->setState('params', $params);

		$agencyName = $app->getUserStateFromRequest($this->context . '.filter.agencies', 'filter_agencies', '', 'string');
		$this->setState('filter.agencies',  $agencyName);

		$userName = $app->getUserStateFromRequest($this->context . '.filter.users', 'filter_users', '', 'string');
		$this->setState('filter.users',  $userName);

		parent::populateState($ordering, $direction);
	}

	/**
	 * Build an SQL query to load the list data.
	 *
	 * @return   JDatabaseQuery
	 *
	 * @since  __DEPLOY_VERSION__
	 */
	protected function getListQuery()
	{
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		$query
			->select(
				$this->getState(
					'list.select', 'DISTINCT a.id as user_id, a.email,a.name,a.username'
				)
			);

		$query->select(array('c.title', 'b.id', 'r.name as role_name', 'r.id as agency_role'));

		$query->from($db->qn('#__users', 'a'));
		$query->join('INNER', $db->qn('#__tjsu_users', 'b') .
		' ON (' . $db->qn('a.id') . ' = ' . $db->qn('b.user_id') . ' AND ' . $db->qn('b.client') . ' = "com_multiagency" )');
		$query->join('INNER', $db->qn('#__tjmultiagency_multiagency', 'c') . ' ON (' . $db->qn('b.client_id') . ' = ' . $db->qn('c.id') . ')');

		$query->join('INNER', $db->qn('#__tjsu_roles', 'r') .
		' ON (' . $db->qn('r.id') . ' = ' . $db->qn('b.role_id') . ')');

		$query->where($db->qn('a.block') . ' = 0');

		$search = $this->getState('filter.search');

		if (!empty($search))
		{
			if (stripos($search, 'username:') === 0)
			{
				$search = $db->quote('%' . $db->escape(substr($search, 9), true) . '%');
				$query->where('a.username LIKE ' . $search);
			}
			else
			{
				$search = $db->quote('%' . str_replace(' ', '%', $db->escape(trim($search), true) . '%'));

				$searches   = array();
				$searches[] = 'a.name LIKE ' . $search;
				$searches[] = 'a.username LIKE ' . $search;
				$searches[] = 'a.email LIKE ' . $search;
				$searches[] = 'c.title LIKE ' . $search;
				$query->where('(' . implode(' OR ', $searches) . ')');
			}
		}

		$agencyFilter = $this->getState('filter.agencies');

		if (!empty($agencyFilter))
		{
			$query->where($db->quoteName('c.title') . '=' . $db->quote($agencyFilter));
		}

		$agencyRoleFilter = $this->getState('filter.agency_role');

		if (!empty($agencyRoleFilter))
		{
			$query->where($db->quoteName('r.id') . '=' . $db->quote($agencyRoleFilter));
		}

		// Add the list ordering clause.
		$orderCol  = $this->state->get('list.ordering');
		$orderDirn = $this->state->get('list.direction');

		if ($orderCol && $orderDirn)
		{
			$query->order($db->escape($orderCol . ' ' . $orderDirn));
		}

		return $query;
	}
}
