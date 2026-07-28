<?php
/**
 * @version    SVN: <svn_id>
 * @package    Com_Multiagency
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2017 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later.
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

jimport('joomla.application.component.modellist');

/**
 * Methods supporting a list of Multiagency records.
 *
 * @since  1.6
 */
class MultiagencyModelLicences extends JModelList
{
	/**
	 * Constructor.
	 *
	 * @param   array  $config  An optional associative array of configuration settings.
	 *
	 * @see        JController
	 * @since      1.6
	 */
	public function __construct($config = array())
	{
		if (empty($config['filter_fields']))
		{
			$config['filter_fields'] = array(
				'id', 'a.id',
				'title','multiagency.title',
				'course_id', 'course.title',
				'total_seats', 'a.total_seats',
				'used_seats', 'a.used_seats',
				'start_date', 'a.start_date',
				'ordering', 'a.ordering',
				'end_date', 'a.end_date',
				'comment', 'a.comment',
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
	 * @since    1.6
	 */
	protected function populateState($ordering = null, $direction = null)
	{
		// Initialise variables.
		$app = JFactory::getApplication();

		// List state information
		$limit = $app->getUserStateFromRequest('global.list.limit', 'limit', $app->get('list_limit'));
		$this->setState('list.limit', $limit);

		$limitstart = $app->getUserStateFromRequest('limitstart', 'limitstart', 0);
		$this->setState('list.start', $limitstart);

		if ($list = $app->getUserStateFromRequest($this->context . '.list', 'list', array(), 'array'))
		{
			foreach ($list as $name => $value)
			{
				// Extra validations
				switch ($name)
				{
					case 'fullordering':
						$orderingParts = explode(' ', $value);

						if (count($orderingParts) >= 2)
						{
							// Latest part will be considered the direction
							$fullDirection = end($orderingParts);

							if (in_array(strtoupper($fullDirection), array('ASC', 'DESC', '')))
							{
								$this->setState('list.direction', $fullDirection);
							}

							unset($orderingParts[count($orderingParts) - 1]);

							// The rest will be the ordering
							$fullOrdering = implode(' ', $orderingParts);

							if (in_array($fullOrdering, $this->filter_fields))
							{
								$this->setState('list.ordering', $fullOrdering);
							}
						}
						else
						{
							$this->setState('list.ordering', $ordering);
							$this->setState('list.direction', $direction);
						}
						break;

					case 'ordering':
						if (!in_array($value, $this->filter_fields))
						{
							$value = $ordering;
						}
						break;

					case 'direction':
						if (!in_array(strtoupper($value), array('ASC', 'DESC', '')))
						{
							$value = $direction;
						}
						break;

					case 'limit':
						$limit = $value;
						break;

					// Just to keep the default case
					default:
						$value = $value;
						break;
				}

				$this->setState('list.' . $name, $value);
			}
		}

		// Receive & set filters
		if ($filters = $app->getUserStateFromRequest($this->context . '.filter', 'filter', array(), 'array'))
		{
			foreach ($filters as $name => $value)
			{
				$this->setState('filter.' . $name, $value);
			}
		}

		$ordering = $app->input->get('filter_order');

		if (!empty($ordering))
		{
			$list             = $app->getUserState($this->context . '.list');
			$list['ordering'] = $app->input->get('filter_order');
			$app->setUserState($this->context . '.list', $list);
		}

		$orderingDirection = $app->input->get('filter_order_Dir');

		if (!empty($orderingDirection))
		{
			$list              = $app->getUserState($this->context . '.list');
			$list['direction'] = $app->input->get('filter_order_Dir');
			$app->setUserState($this->context . '.list', $list);
		}

		$list = $app->getUserState($this->context . '.list');

		if (empty($list['ordering']))
		{
			$list['ordering'] = 'ordering';
		}

		if (empty($list['direction']))
		{
			$list['direction'] = 'asc';
		}

		if (isset($list['ordering']))
		{
			$this->setState('list.ordering', $list['ordering']);
		}

		if (isset($list['direction']))
		{
			$this->setState('list.direction', $list['direction']);
		}
	}

	/**
	 * Build an SQL query to load the list data.
	 *
	 * @return   JDatabaseQuery
	 *
	 * @since    1.6
	 */
	protected function getListQuery()
	{
		$app  = JFactory::getApplication();
		$input = JFactory::getApplication()->input;

		$user = Factory::getUser();
		$canManageAllLicences = $user->authorise('core.manage.all.licences', 'com_multiagency');

		// Create a new query object.
		$db    = $this->getDbo();
		$query = $db->getQuery(true);

		// Select the required fields from the table.
		$query
			->select(
				$this->getState(
					'list.select', 'a.*, course.title, multiagency.title as multiagencyname'
				)
			);

		$query->from('`#__tjmultiagency_licences` AS a');

		// Join over the users for the checked out user.
		//~ $query->select('uc.name AS uEditor');
		//~ $query->join('LEFT', '#__users AS uc ON uc.id=a.checked_out');

		//~ // Join over the created by field 'created_by'
		//~ $query->join('LEFT', '#__users AS created_by ON created_by.id = a.created_by');

		//~ // Join over the created by field 'modified_by'
		//~ $query->join('LEFT', '#__users AS modified_by ON modified_by.id = a.modified_by');
		
		$query->join('INNER', '#__tjlms_courses AS course ON course.id = a.course_id');
		$query->join('INNER', '#__tjmultiagency_multiagency AS multiagency ON multiagency.id = a.multiagency_id');
		$query->select('cp.time_measure, cp.duration');
		$query->join('LEFT', '#__tjlms_subscription_plans AS cp ON cp.id=a.plan_id');

		if (!$canManageAllLicences)
		{
			$query->where('multiagency.manager_id = ' . (int) $user->id);
		}

		$cour_id = $app->getUserState('course_id');
		$manager_id = $app->getUserState('user_id');

		if ($cour_id)
		{
			$query->where("a.course_id = '" . $db->escape($cour_id) . "'");
		}

		if ($manager_id)
		{
			$query->WHERE($db->quoteName('a.multiagency_id') . '= (' . ("select id from #__tjmultiagency_multiagency where manager_id =" . $manager_id) . ')');
		}

		if (!JFactory::getUser()->authorise('core.edit', 'com_multiagency'))
		{
			$query->where('a.state = 1');
		}

		// Filter by search in title
		$search = $this->getState('filter.search');

		if (!empty($search))
		{
			if (stripos($search, 'id:') === 0)
			{
				$query->where('a.id = ' . (int) substr($search, 3));
			}
			else
			{
				$search = $db->Quote('%' . $db->escape($search, true) . '%');
				$query->where('(' . $db->quoteName('a.total_seats') . ' LIKE '
									. $search . 'OR'
									. $db->quoteName('a.used_seats') . ' LIKE '
									. $search . 'OR'
									. $db->quoteName('multiagency.title') . ' LIKE '
									. $search . 'OR'
									. $db->quoteName('course.title') . ' LIKE '
									. $search . ')');
			}
		}

		// Add the list ordering clause.
		$orderCol  = $this->getState('list.ordering', 'a.ordering');
		$orderDirn = $this->getState('list.direction', 'ASC');

		if ($orderCol && $orderDirn)
		{
			$query->order($db->escape($orderCol . ' ' . $orderDirn));
		}

		return $query;
	}

	/**
	 * Method to get an array of data items
	 *
	 * @return  mixed An array of data on success, false on failure.
	 */
	public function getItems()
	{
		$items = parent::getItems();

		foreach ($items as $item)
		{
			if (isset($item->course_id))
			{
				$values = explode(',', $item->course_id);

				$textValue = array();
				$usedSeats = $item->used_seats;
				$totalSeats = $item->total_seats;
				$item->availableSeats = $totalSeats - $usedSeats;
			}
		}

		return $items;
	}

	/**
	 * Overrides the default function to check Date fields format, identified by
	 * "_dateformat" suffix, and erases the field if it's not correct.
	 *
	 * @return void
	 */
	protected function loadFormData()
	{
		$app              = JFactory::getApplication();
		$filters          = $app->getUserState($this->context . '.filter', array());
		$error_dateformat = false;

		foreach ($filters as $key => $value)
		{
			if (strpos($key, '_dateformat') && !empty($value) && $this->isValidDate($value) == null)
			{
				$filters[$key]    = '';
				$error_dateformat = true;
			}
		}

		if ($error_dateformat)
		{
			$app->enqueueMessage(JText::_("COM_MULTIAGENCY_SEARCH_FILTER_DATE_FORMAT"), "warning");
			$app->setUserState($this->context . '.filter', $filters);
		}

		return parent::loadFormData();
	}

	/**
	 * Checks if a given date is valid and in a specified format (YYYY-MM-DD)
	 *
	 * @param   string  $date  Date to be checked
	 *
	 * @return bool
	 */
	private function isValidDate($date)
	{
		$date = str_replace('/', '-', $date);

		return (date_create($date)) ? JFactory::getDate($date)->format("Y-m-d") : null;
	}

	/**
	 * Method to get an array of data items
	 *
	 * @param   string  $multiagencyId  multiagencyId to be checked
	 *
	 * @param   string  $courseId       courseId to be checked
	 *
	 * @return  mixed An array of data on success, false on failure.
	 */
	public function getLicenceId($multiagencyId, $courseId)
	{
		$db = JFactory::getDbo();
		$query = "select id from #__tjmultiagency_licences where multiagency_id=" . $multiagencyId . " and course_id=" . $courseId;
		$db->setQuery($query);
		$results = $db->loadObject();

		return $results;
	}

	/**
	 * Method to check license condition on start-end date, count and role base acl
	 *
	 * @param   int  $licenseId  licenseId to be checked
	 *
	 * @return  mixed An array of data on success, false on failure.
	 */
	public function isValidLicense($licenseId)
	{
		BaseDatabaseModel::addIncludePath(JPATH_SITE . '/components/com_multiagency/models/licenceform.php');
		$licenseModel = BaseDatabaseModel::getInstance('LicenceForm', 'MultiagencyModel');
		$licenseData = $licenseModel->getData($licenseId);
		$subuserAuth = RBACL::authorise(Factory::getUser()->id, 'com_multiagency', 'core.manageenrollment', 'com_multiagency');

		if ($this->isValidSubscription($licenseData->id, $licenseData->total_seats) && $subuserAuth)
		{
			return true;
		}
		else
		{
			return false;
		}
	}
	
	/**
	 * Check licnese is active or expired
	 *
	 * @param   INT  $licenseId   license id
	 * @param   INT  $totalCount  license total count
	 *
	 * @return boolean
	 *
	 * @since __DEPLOY__VERSION__
	 */
	public function isValidSubscription($licenseId, $totalCount = 0)
	{
		if ($licenseId)
		{
			$db = Factory::getDbo();
			$query = $db->getQuery(true);
			$query->select($db->quoteName(array('id')));
			$query->from($db->quoteName('#__tjmultiagency_licences'));
			$query->where($db->quoteName('id') . ' = ' . $licenseId);

			// Check available seats
			if ($totalCount > 0 )
			{
				$query->where($db->quoteName('total_seats') . ' > ' . $db->quoteName('used_seats'));
			}

			// Check on expiration date get current date from php to avoid server timezone issue
			$currentdate = Factory::getDate('now', 'UTC');
			$query->where($db->quoteName('end_date') . ' >= ' . $db->quote($currentdate));
			$query->where($db->quoteName('start_date') . ' <= ' . $db->quote($currentdate));
			$db->setQuery($query);

			return ($db->loadResult()) ? true : false;
		}
	}
}
