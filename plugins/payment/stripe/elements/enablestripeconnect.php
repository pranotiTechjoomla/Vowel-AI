<?php
/**
 * @package     FasterJoomla Admin components
 *
 * @author Riccardo Zorn support@fasterjoomla.com
 * @copyright (C) 2012 - 2021 http://www.fasterjoomla.com
 * @license GNU/GPL v2 or greater http://www.gnu.org/licenses/gpl-2.0.html
 * 
 * used like:
 * <field name="Connect" type="stripeconnect" 
						label="STRIPE_CONNECT_CONNECT" description="STRIPE_CONNECT_CONNECT_DESC"/>

		adds the "connect" button to the Vendor payment options.
 */

defined('_JEXEC') or die;

jimport('joomla.form.formfield');
jimport('joomla.plugin.plugin' );

class JFormFieldEnablestripeconnect extends JFormField
{
	
	protected $type = 'enableestripeconnect';
	
	protected function getInput() {
    $this->loadLanguage();
		$label = !empty($this->element['label'])?$this->element['label']:'STRIPE_ENABLE_CONNECT';
		$class = !empty($this->element['class'])?$this->element['class']:'basestyle';
    $value = (!empty($this->value))?$this->value:'0';
	  $header='';
		
		$body=$this->getEnableStripeConnectButton($value);
		
		return "<div class='stripeconnect $class'>".
			"<div class='body'>$body</div> 			
		</div>";
	}

	function getEnableStripeConnectButton($value) {
		
		$body = [];
		$stripePlugin = JPluginHelper::getPlugin('system','stripe_connect');
		if (!empty($stripePlugin)) {
		
    $check0 = 'checked="checked"';
    $check1 = '';
    $class0 = 'active btn-danger';
    $class1 = '';

    if ($value) {
      $check0 = '';
      $check1 = 'checked="checked"';
      $class0 = '';
      $class1 = 'active btn-success';
    }

    $body[] =
        '
        <fieldset id="'.$this->id.'" class="btn-group btn-group-yesno radio">						
          <input type="radio" id="'.$this->id.'0" name="'.$this->name.'" value="0" '.$check0.'>			
          <label for="'.$this->id.'0" class="btn '.$class0.'">
          '.JTEXT::_('JNO').'			</label>
            
          <input type="radio" id="'.$this->id.'1" name="'.$this->name.'" value="1" '.$check1.'>			
          <label for="'.$this->id.'1" class="btn '.$class1.'">
          '.JTEXT::_('JYES').'			</label>
        </fieldset>
        ';
			
		} else {
			$body[] = '<label>';
      if (file_exists(JPATH_PLUGINS . '/system/stripe_connect/stripe_connect.php')){
        $body[] = JText::_('STRIPE_CCONF_CONNECT_PLUGIN_DISABLED');
      } else  {
        $body[] = JText::_('STRIPE_CCONF_CONNECT_PLUGIN_NOT_INSTALLED');
      }
      $body[] = '</label>';//'Stripe Connect is not enabled';
		}
		
		return join('',$body);
	}

	private function loadLanguage()
	{
		$lang = JFactory::getLanguage();
		$lang->load('plg_payment_stripe', JPATH_PLUGINS . '/payment/stripe', null, false, true);
	}
}
