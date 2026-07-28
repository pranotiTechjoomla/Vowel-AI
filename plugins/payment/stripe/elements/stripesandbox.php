<?php
/**
 * @package     FasterJoomla Admin components
 *
 * @author Riccardo Zorn support@fasterjoomla.com
 * @copyright (C) 2012 - 2021 http://www.fasterjoomla.com
 * @license GNU/GPL v2 or greater http://www.gnu.org/licenses/gpl-2.0.html
 */

defined('_JEXEC') or die;

jimport('joomla.form.formfield');
jimport('joomla.plugin.plugin' );

class JFormFieldStripesandbox extends JFormField
{
	
  protected $type = 'stripesandbox';
  
  function init()
	{
		$lang = JFactory::getLanguage();
    return $lang->load('plg_payment_stripe', JPATH_PLUGINS . '/payment/stripe', null, false, true);
  }
	
	protected function getInput() {
    $this->init();
		$title = !empty($this->element['title'])?$this->element['title']:'Stripe Sandbox';
		
		$title=JText::_($title);
		$header='';
		
		return "<div class='stripelive'>".
      $this->getStripeSandboxButton()  .
    '</div>';
	}

  function getShowToAdminSetting() {
    $stripePlugin = JPluginHelper::getPlugin('payment','stripe');
		if (!$stripePlugin) {
			JError::raiseWarning(521,'Could not retrieve Stripe plugin sandbox setting');
			return true;
		}
    $stripeParams = new JRegistry($stripePlugin->params);
    return $stripeParams->get('enableUserToDisableConnect')==2;
  }

	function getStripeSandboxButton() {
		
		$body = [];//'<h1>stripe connectme</h1>'];
		$body[] = "<style>
								.stripelive {
									
								} 
              </style>";
    // determine 
    if (
      (
        JPATH_BASE == JPATH_ADMINISTRATOR
      )
      ||
      (
        $this->getShowToAdminSetting() != "2"
      )
    ) {
      $body[] = '<select name="vendorStripeLive" type="radio" default="1" label="Sandbox">
                  <option value="-1">'.JText::_("STRIPE_CCONF_CONNECT_DISABLE").'</option>
                  <option value="0">'.JText::_("STRIPE_CCONF_CONNECT_SANDBOX").'</option>
                  <option value="1">'.JText::_("STRIPE_CCONF_CONNECT_LIVE").'</option>
                 </select>';
    } else {
      $body[] = '<input name="vendorStripeLive" type="hidden" default="1">'.JText::_("STRIPE_CCONF_SANDBOX_ADMIN");
    }

    
		
		
		return join('',$body);
	}
	
}
