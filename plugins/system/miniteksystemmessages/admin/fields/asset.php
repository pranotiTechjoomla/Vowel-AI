<?php
/**
* @title        Minitek System Messages
* @copyright    Copyright (C) 2011-2019 Minitek, All rights reserved.
* @license   	  GNU General Public License version 3 or later.
* @author url   https://www.minitek.gr/
* @developers   Minitek.gr / Yannis Maragos
*/
defined('_JEXEC') or die('Restricted access');

jimport('joomla.form.formfield');

class JFormFieldAsset extends JFormField
{
  protected $type = 'Asset';

  protected function getInput()
	{
    JFactory::getDocument()->addStyleSheet(JURI::root().$this->element['path'].'style.css');

		return null;
  }
}
