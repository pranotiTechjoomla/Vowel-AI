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

use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Toolbar\Toolbar;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ContentHelper;

/**
 * View class for a list of Users.
 *
 * @since  __DEPLOY_VERSION__
 */
class MultiagencyViewUsers extends HtmlView
{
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
		$this->state = $this->get('State');
		$this->items = $this->get('Items');

		$this->pagination = $this->get('Pagination');
		$this->filterForm    = $this->get('FilterForm');
		$this->activeFilters = $this->get('ActiveFilters');

		MultiagencyHelpersMultiagency::addSubmenu('users');

		$this->sidebar = JHtmlSidebar::render();
		$this->addToolbar();

		parent::display($tpl);
	}

	/**
	 * Add the page title and toolbar.
	 *
	 * @return void
	 *
	 * @since  __DEPLOY_VERSION__
	 */
	protected function addToolBar()
	{
		$canDo     = ContentHelper::getActions('com_multiagency');
		$toolbar = JToolbar::getInstance('toolbar');

		ToolbarHelper::title(Text::_('COM_MULTIAGENCY_USER_VIEW'), 'users');

		if ($canDo->get('core.create'))
		{
			ToolbarHelper::addNew('user.add');
		}

		if ($canDo->get('core.edit'))
		{
			ToolBarHelper::editList('user.edit', 'JTOOLBAR_EDIT');
		}
		$button = '<a data-toggle="modal" href="#import" class="btn btn-small">
						<span class="icon-upload"></span>' . JText::_('COM_MULTIAGENCY_TITLE_USERS_IMPORT') . '</a>';
						
		$toolbar->appendButton('Custom', $button);
	}
}
