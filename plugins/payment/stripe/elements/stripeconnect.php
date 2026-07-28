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

class JFormFieldStripeconnect extends JFormField
{
	
	protected $type = 'stripeconnect';
	
	protected function getInput() {
		$this->loadLanguage();
		$title = !empty($this->element['title'])?$this->element['title']:'STRIPE_CCONF_CONNECT_TITLE';
		$class = !empty($this->element['class'])?$this->element['class']:'basestyle';
	
		$title=JText::_($title);
		$header='';
		
		$body=$this->getStripeConnectButton();
		
		return "<div class='stripeconnect $class'>".
			"<div class='body'>$body</div> 			
		</div>";
	}

	function getStripeConnectButton() {
		
		$body = [];
		
		$body[] = "<style>
								.stripenotices {
									margin-left:3rem;
									min-width:40rem;
									padding:0.5rem;
									font-style:oblique;
									border-top:1px solid #ccc;
									border-bottom:1px solid #ccc;
									background-color:#e9e9e9;
								} 
							</style>";
		$stripePlugin = JPluginHelper::getPlugin('system','stripe_connect');
		if (!empty($stripePlugin)) {
			$stripeConnectButton = JEventDispatcher::getInstance()->trigger('getStripeConnectButtonContainerForTJVendor', [
				JFactory::getApplication()->input->get('client')
			]);
			if(!empty($stripeConnectButton)){
				// the Stripe Connect plugin examined the params; now we know
				// for sure that we can use Stripe Connect.
				$stripeConnectButton = $stripeConnectButton[0];
				$body[] = $stripeConnectButton;
				
			} else {
				$body[] = JText::_('STRIPE_CCONF_CONNECT_NOT_ENABLED');//'Stripe Connect is not enabled';
			}
		} else {
			$body[] = JText::_('STRIPE_CCONF_CONNECT_PLUGIN_DISABLED');//'Stripe Connect is not enabled';
		}
		
		return join('',$body);
	}

	private function loadLanguage()
	{
		$lang = JFactory::getLanguage();
		$lang->load('plg_payment_stripe', JPATH_PLUGINS . '/payment/stripe', null, false, true);
	}
}
