<?php
/**
 * @version    SVN: <svn_id>
 * @package    Com_Multiagency
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2017 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later.
 */

// No direct access
defined('_JEXEC') or die;

jimport('joomla.application.component.view');
JLoader::import('components.com_multiagency.helpers.multiagency', JPATH_SITE);
/**
 * View to edit
 *
 * @since  1.6
 */
class MultiagencyViewMultiagencyform extends JViewLegacy
{
	protected $state;

	protected $item;

	protected $form;

	protected $params;

	protected $canSave;

	/**
	 * Display the view
	 *
	 * @param   string  $tpl  Template name
	 *
	 * @return void
	 *
	 * @throws Exception
	 */
	public function display($tpl = null)
	{
		$app  = JFactory::getApplication();
		$user = JFactory::getUser();
		$MultiagencyFrontendHelpers = new MultiagencyFrontendHelpers;
		$isGRI = $user->authorise('core.view.all', 'com_multiagency');

		if ($user->guest)
		{
			$return = base64_encode(JUri::getInstance());
			$login_url_with_return = JRoute::_('index.php?option=com_users&return=' . $return);
			$app->enqueueMessage(JText::_('JERROR_ALERTNOAUTHOR'), 'notice');
			$app->redirect($login_url_with_return, 403);
		}
		elseif(!($isGRI))
		{
			$app->enqueueMessage(JText::_('JERROR_ALERTNOAUTHOR'), 'error');
			$app->setHeader('status', 403, true);

			return;
		}

		$this->state   = $this->get('State');

		if (!empty($this->get('Data')->id))
		{
			$managerId = $this->get('Data')->manager_id;

			if ($MultiagencyFrontendHelpers->Checkifinstalled('com_easysocial'))
			{
				$user = ES::user($managerId);
				$fields = $user->getFieldValue("JOOMLA_FULLNAME");
				$this->get('Data')->email = $user->email;
				$this->get('Data')->name = $user->name;
				$this->get('Data')->first_name = $fields->first;
				$this->get('Data')->last_name = $fields->last;
			}
			else
			{
				$manager = JFactory::getUser($managerId);
				$this->get('Data')->email = $manager->email;
				$this->get('Data')->name = $manager->name;

				$userFullName = explode(' ', $manager->name);
				$this->get('Data')->first_name = $userFullName[0];
				$this->get('Data')->last_name = $userFullName[1];
			}
		}

		$this->item    = $this->get('Data');

		$this->model   = $this->getModel('multiagencyForm');
		$this->params  = $app->getParams('com_multiagency');
		$this->canSave = $this->get('CanSave');
		$this->form	   = $this->get('Form');

		$canManageAllAgencies = $user->authorise('core.manage.all.agencies', 'com_multiagency');

		if (!$canManageAllAgencies && !$this->item->id)
		{
			$app->enqueueMessage(JText::_('JERROR_ALERTNOAUTHOR'), 'error');
			$app->setHeader('status', 403, true);

			return;
		}

		$path = JPATH_SITE . '/components/com_tjfields/helpers/geo.php';

		if (!class_exists('tmtTestsHelper'))
		{
			// Require_once $path
			JLoader::register('TjGeoHelper', $path);
			JLoader::load('TjGeoHelper');
		}

		$tjGeoHelper = TjGeoHelper::getInstance('TjGeoHelper');

		// Get country list
		$defaultCountry = array();
		$defaultCountry['id'] = '';
		$defaultCountry['country'] = JText::_('COM_MULTIAGENCY_SELECT_COUNTRY');
		$this->countryList = (array) $tjGeoHelper->getCountryList();
		$this->countryList = array_merge(array($defaultCountry), $this->countryList);

		// Get manager list
		$defaultManager = array();
		$defaultManager['id'] = '';
		$defaultManager['username'] = JText::_('COM_MULTIAGENCY_SELECT_MULTIAGENCY_MANAGER');
		$this->managerList = (array) $this->model->getMultiagencyManagers();
		$this->managerList = array_merge(array($defaultManager), $this->managerList);

		// Check for errors.
		if (count($errors = $this->get('Errors')))
		{
			throw new Exception(implode("\n", $errors));
		}

		$this->_prepareDocument();

		parent::display($tpl);
	}

	/**
	 * Prepares the document
	 *
	 * @return void
	 *
	 * @throws Exception
	 */
	protected function _prepareDocument()
	{
		$app   = JFactory::getApplication();
		$menus = $app->getMenu();
		$title = null;

		// Because the application sets a default page title,
		// we need to get it from the menu item itself
		$menu = $menus->getActive();

		if ($menu)
		{
			$this->params->def('page_heading', $this->params->get('page_title', $menu->title));
		}
		else
		{
			$this->params->def('page_heading', JText::_('COM_MULTIAGENCY_DEFAULT_PAGE_TITLE'));
		}

		$title = $this->params->get('page_title', '');

		if (empty($title))
		{
			$title = $app->get('sitename');
		}
		elseif ($app->get('sitename_pagetitles', 0) == 1)
		{
			$title = JText::sprintf('JPAGETITLE', $app->get('sitename'), $title);
		}
		elseif ($app->get('sitename_pagetitles', 0) == 2)
		{
			$title = JText::sprintf('JPAGETITLE', $title, $app->get('sitename'));
		}

		$this->document->setTitle($title);

		if ($this->params->get('menu-meta_description'))
		{
			$this->document->setDescription($this->params->get('menu-meta_description'));
		}

		if ($this->params->get('menu-meta_keywords'))
		{
			$this->document->setMetadata('keywords', $this->params->get('menu-meta_keywords'));
		}

		if ($this->params->get('robots'))
		{
			$this->document->setMetadata('robots', $this->params->get('robots'));
		}
	}
}
