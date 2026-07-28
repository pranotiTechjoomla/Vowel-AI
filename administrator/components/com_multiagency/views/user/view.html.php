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
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\Helper\ContentHelper;

/**
 * View to edit
 *
 * @since  __DEPLOY_VERSION__
 */
class MultiagencyViewUser extends HtmlView
{
	/**
	 * The actions the user is authorised to perform
	 *
	 * @var  JObject
	 */
	protected $canDo;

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
		$this->item  = $this->get('Item');
		$this->form  = $this->get('Form');

		// Check for errors.
		if (count($errors = $this->get('Errors')))
		{
			throw new Exception(implode("\n", $errors));
		}

		$this->addToolbar();
		parent::display($tpl);
	}

	/**
	 * Add the page title and toolbar.
	 *
	 * @return void
	 *
	 * @throws Exception
	 */
	protected function addToolbar()
	{
		Factory::getApplication()->input->set('hidemainmenu', true);

		$user      = Factory::getUser();
		$canDo     = JHelperContent::getActions('com_multiagency');
		ToolBarHelper::title(Text::_('COM_MULTIAGENCY_TITLE_USER'), 'user.png');

		if ($canDo->get('core.edit') || $canDo->get('core.create'))
		{
			ToolbarHelper::apply('user.apply', 'JTOOLBAR_APPLY');
			ToolBarHelper::save('user.save', 'JTOOLBAR_SAVE');
		}

		if ($canDo->get('core.create') && $canDo->get('core.manage'))
		{
			ToolBarHelper::save2new('user.save2new', 'JTOOLBAR_SAVE_AND_NEW');
		}

		if (empty($this->item->id))
		{
			ToolBarHelper::cancel('user.cancel');
		}
		else
		{
			ToolBarHelper::cancel('user.cancel', 'JTOOLBAR_CLOSE');
		}
	}
}
