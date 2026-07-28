<?php
/**
 * @package        K2
 * @author        JoomlaWorks http://www.joomlaworks.net
 * @copyright    Copyright (c) 2006 - 2012 JoomlaWorks Ltd. All rights reserved.
 * @license        GNU/GPL license: http://www.gnu.org/copyleft/gpl.html
 */

// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Form\FormHelper;

FormHelper::loadFieldClass('list');

class JFormFieldK2Categories extends \Joomla\CMS\Form\Field\ListField
{

    protected function getOptions()
    {
        // Really need to add a tree view to this, but not today..
        $db = Factory::getDBO();

        $query = "SELECT `name` AS text, `id` AS 'value'  FROM #__k2_categories  WHERE trash = 0 ORDER BY parent, ordering";
        $db->setQuery($query);
        $mitems = $db->loadObjectList();

        if(isset($this->element['show_root']))
        {
            $all = new stdClass();
            $all->text = Text::_('JGLOBAL_ROOT');
            $all->value = "0";
            array_unshift($mitems, $all);
        }

        return $mitems;
    }
}

