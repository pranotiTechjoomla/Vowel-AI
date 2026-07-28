<?php
/**
 * @package         JFBConnect
 * @copyright (c)   2009-2023 by SourceCoast - All Rights Reserved
 * @license         http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 * @version         Release v9.1.55
 * @build-date      2023/11/27
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Form\FormHelper;

HTMLHelper::_('jquery.framework');

jimport('joomla.form.helper');
FormHelper::loadFieldClass('list');

class JFormFieldWidgetList extends \Joomla\CMS\Form\FormField
{
    public $type = 'WidgetList';

    protected function getInput()
    {
        Factory::getApplication()->getDocument()->addScript('components/com_jfbconnect/assets/js/jfbcadmin-template.js');
        Factory::getApplication()->getDocument()->addScript('components/com_jfbconnect/assets/jfbconnect-admin.js');

        $modProvider = $this->form->getValue('params.provider_type');
        $widgets = JFBCFactory::getAllWidgets($modProvider);

        $options = array();
        $options[] = HTMLHelper::_('select.option', "widget", "--Select your widget--");
        foreach ($widgets as $widget)
        {
            $options[] = HTMLHelper::_('select.option', $widget->getSystemName(), $widget->getName());
        }

        $html = HTMLHelper::_('select.genericlist', $options, 'jform[params][widget_type]', 'class="custom-select" onchange="jfbcAdmin.scsocialwidget.fetchSettings(this.value);"', 'value', 'text', $this->form->getValue('params.widget_type'));
        return '<div id="widget_list">' . $html . '</div>';
    }

    protected function getLabel()
    {
        return '';
    }
}
