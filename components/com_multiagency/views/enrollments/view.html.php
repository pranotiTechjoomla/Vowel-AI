<?php
/**
 * @package     Multiagency
 * @subpackage  multiagency
 *
 * @copyright   Copyright (C) 2009 - 2019 Techjoomla. All rights reserved.
 * @license     http:/www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */

// No direct access
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView;

/**
 * View to edit multiagency
 *
 * @package  Multiagency
 *
 * @since    __DEPLOY_VERSION__
 */
class MultiagencyViewEnrollments extends HtmlView
{
	protected $state;

	protected $item;

	protected $form;

	protected $params;

	protected $app;

	/**
	 * @var JPagination
	 */
	protected $pagination;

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
		$this->app  = Factory::getApplication();
		$this->user = Factory::getUser();
		$this->params        = $this->app->getParams('com_multiagency');

		// Shika code
		JLoader::import('administrator.components.com_tjlms.helpers.tjlms', JPATH_SITE);
		$this->canDo 	 = TjlmsHelper::getActions();
		$canEnroll		 = false;
		$this->selectedcourse = $this->app->input->get('selectedcourse', '0', 'ARRAY');
		$this->courseInfo = $this->course_id = (int) $this->selectedcourse[0];
		$this->type = $this->app->input->get('type', '');
		$this->model = $this->getModel();

		if ($this->course_id)
		{
			$tjlmsCoursesHelper = new TjlmsCoursesHelper;
			$this->courseInfo = $tjlmsCoursesHelper->getCourseColumn($this->course_id, array('title','access'));
		}

		if (!$this->courseInfo)
		{
			$this->app->enqueueMessage(JText::_('COM_TJLMS_COURSE_DOES_NOT_EXISTS'), 'error');

			return false;
		}

		if ($this->course_id)
		{
			$canEnroll = TjlmsHelper::canManageCourseEnrollment($this->course_id);
			$canEnroll = true;
		}
		else
		{
			$canEnroll = TjlmsHelper::canManageEnrollment();

			// Own courses enrollment access
			if ($canEnroll === -1)
			{
				$this->setState('filter.created_by', $this->user->id);
			}
		}

		if (!$canEnroll && ($this->type != 'reco' || !$this->user->id))
		{
			$this->app->enqueueMessage(JText::_('JERROR_ALERTNOAUTHOR'), 'error');

			return false;
		}

		$this->state = $this->get('State');
		$this->state->set('filter.selectedcourse', $this->selectedcourse);

		// Only Manager
		if ($canEnroll === -2)
		{
			$this->state->set('filter.subuserfilter', 1);
		}

		if ($this->type == 'reco')
		{
			$this->state->set('filter.subuserfilter', 0);
		}

		$this->items = $this->model->getItems();

		$this->pagination = $this->get('Pagination');
		$this->filterForm = $this->get('FilterForm');

		$this->activeFilters = $this->get('ActiveFilters');

		// Only Manager
		if ($canEnroll === -2)
		{
			$this->filterForm->removeField('subuserfilter', 'filter');
		}

		$comtjlmsHelper = new comtjlmsHelper;
		$this->aclGroups = $comtjlmsHelper->getACLGroups($this->courseInfo->access);

		// Check for errors.
		if (count($errors = $this->get('Errors')))
		{
			throw new Exception(implode("\n", $errors));
		}

		$comtjlmsHelper::getLanguageConstant();
		$this->prepareDocument();

		parent::display($tpl);
	}

	/**
	 * Prepares the document
	 *
	 * @return void
	 *
	 * @throws Exception
	 */
	protected function prepareDocument()
	{
		$menus = $this->app->getMenu();
		$title = null;

		// Because the application sets a default page title,
		// We need to get it from the menu item itself
		$menu = $menus->getActive();

		if ($menu)
		{
			$this->params->def('page_heading', $this->params->get('page_title', $menu->title));
		}
		else
		{
			$this->params->def('page_heading', Text::_('COM_MULTIAGENCY_ENROLLMENTS_PAGE_TITLE'));
		}

		$title = $this->params->get('page_title', '');

		if (empty($title))
		{
			$title = $this->app->get('sitename');
		}
		elseif ($this->app->get('sitename_pagetitles', 0) == 1)
		{
			$title = Text::sprintf('JPAGETITLE', $this->app->get('sitename'), $title);
		}
		elseif ($this->app->get('sitename_pagetitles', 0) == 2)
		{
			$title = Text::sprintf('JPAGETITLE', $title, $this->app->get('sitename'));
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
