<?php

/**
 * @version    CVS: 1.0.0
 * @package    Com_Tjlogin
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */
// No direct access
defined('_JEXEC') or die;

jimport('joomla.application.component.view');

use \Joomla\CMS\Language\Text;

/**
 * View class for a list of Tjlogin.
 *
 * @since  1.6
 */
class TjloginViewDashboard extends \Joomla\CMS\MVC\View\HtmlView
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
		TjloginHelper::addSubmenu('dashboard');

		$this->addToolbar();

		$this->sidebar = JHtmlSidebar::render();
		parent::display($tpl);
	}

	/**
	 * Add the page title and toolbar.
	 *
	 * @return void
	 *
	 * @since    1.6
	 */
	protected function addToolbar()
	{
		$state = $this->get('State');
		$canDo = TjloginHelper::getActions();

		JToolBarHelper::title(Text::_('COM_TJLOGIN_TITLE_DASHBOARD'), 'dashboard.png');

		if ($canDo->get('core.admin'))
		{
			JToolBarHelper::preferences('com_tjlogin');
		}

		JHtmlSidebar::setAction('index.php?option=com_tjlogin&view=dashboard');
	}
}
