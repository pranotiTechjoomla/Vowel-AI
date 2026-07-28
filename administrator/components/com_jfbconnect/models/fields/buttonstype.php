<?php
/**
 * @package         JFBConnect
 * @copyright (c)   2009-2023 by SourceCoast - All Rights Reserved
 * @license         http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 * @version         Release v9.1.55
 * @build-date      2023/11/27
 */

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Form\FormHelper;

jimport('joomla.form.helper');
FormHelper::loadFieldClass('list');

class JFormFieldButtonstype extends \Joomla\CMS\Form\Field\ListField
{
    public function getInput()
    {
        $onchange = "if (this.value=='default')
        {
            document.getElementById('loginbutton_custom_notice').style.display='block';
            var fieldsets = document.getElementsByTagName('fieldset');
            for(var i = 0; i < fieldsets.length; i++) {
                if(fieldsets[i].id.indexOf('jform_params_') == 0 && fieldsets[i].id.indexOf('_loginbuttons_') > 0) {
                    fieldsets[i].style.display='none';
                }
            }
        }
        else
        {
            document.getElementById('loginbutton_custom_notice').style.display='none';
            var fieldsets = document.getElementsByTagName('fieldset');
            for(var i = 0; i < fieldsets.length; i++) {
                if(fieldsets[i].id.indexOf('jform_params_') == 0 && fieldsets[i].id.indexOf('_loginbuttons_') > 0) {
                    fieldsets[i].style.display='block';
                }
            }
        }";
        // J3.x
        $this->onchange = $onchange;
        // J2.5
        $this->element->addAttribute('onchange', $onchange);
        return parent::getInput();
    }

    public function getOptions()
    {
        JFBConnectUtilities::loadLanguage('com_jfbconnect', JPATH_ADMINISTRATOR);
        $options = array();
        $options[] = HTMLHelper::_(
        				'select.option', 'default',
                        Text::_('COM_JFBCONNECT_SOCIAL_LOGIN_BUTTON_TYPE_DEFAULT'), 'value', 'text');
        $options[] = HTMLHelper::_(
        				'select.option', 'custom',
        				Text::_('COM_JFBCONNECT_SOCIAL_LOGIN_BUTTON_TYPE_CUSTOM'), 'value', 'text');
        return $options;
    }
}
