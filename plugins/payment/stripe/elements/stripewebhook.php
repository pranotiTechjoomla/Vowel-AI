<?php
/**
 * @package     FasterJoomla Admin components
 *
 * @author Riccardo Zorn support@fasterjoomla.com
 * @copyright (C) 2012 - 2021 http://www.fasterjoomla.com
 * @license GNU/GPL v2 or greater http://www.gnu.org/licenses/gpl-2.0.html
 * 
 * used like:
 * <field name="webhooks" type="stripewebhook" />		
 */

defined('_JEXEC') or die;

jimport('joomla.form.formfield');

class JFormFieldStripewebhook extends JFormField
{
	
	protected $type = 'stripewebhook';
	
	protected function getInput() {
		$this->loadLanguage();
		$description = !empty($this->element['description'])?$this->element['description']:'n/a';
    $description=JText::_($description);
		//$title=JText::_($title);
		$header='';
		
		$body=$this->getStripeWebhookButton();
		$root = rtrim(JUri::root(), '/');
		
		return "<div class='stripeWebhook'>".
		
			"<div class='activehooks'><iframe name='stripeWebhookEndpoints' id='stripeWebhookEndpoints' src='$root/index.php?action=stripepayment_setup_list_webhooks' border='0'></iframe></div>".
			"<h4>$description</h4>".
			"<div class='body'>$body</div> 			
		</div>";
	}

	function getStripeWebhookButton() {
		$root = rtrim(JUri::root(), '/');
		$webhookConfirm = JText::_('STRIPE_WEBHOOK_SETUP_CONFIRM');
		$webhookConfirmConnect = JText::_('STRIPE_WEBHOOK_CONNECT_SETUP_CONFIRM');
		

		return
			"<script>
			  console.log('stripe webhook button set up');
				function setupWebhook(e) {
          e = e? e: event;
          if (e.preventDefault) {
            e.preventDefault();
          }
          if (confirm('$webhookConfirm')) {
            console.log('setting up...', e );
            
            var url = '$root/index.php?action=stripepayment_setup_webhook';
            window.frames['stripeWebhookDest'].location.href = url;
          }
				}

				function setupWebhookConnect(e) {
          e = e? e: event;
          if (e.preventDefault) {
            e.preventDefault();
          }
          if (confirm('$webhookConfirmConnect')) {
            console.log('setting up webhook connect...', e );
            
            var url = '$root/index.php?action=stripepayment_setup_webhook_connect';
            window.frames['stripeWebhookDest'].location.href = url;
          }
				}

				// callback from the call which creates the webhook to store the relevant secret.
				function updateSecret(live, secret, connect) {
					console.log('updating secret',live,secret);
					// jform_params_webhook_secret_sandbox and jform_params_webhook_connect_secret_sandbox
					if (connect) {
						connect = 'connect_';
					} else {
						connect = '';
					}
					var fieldId = connect + 'secret_sandbox';
					if (live) {
						fieldId =  connect + 'secret_live';
					}
					fieldId = 'jform_params_webhook_' + fieldId;
					document.getElementById(fieldId).value = secret;
					window.alert('Webhook created. Now save the plugin configuration to store its secret key');
				} 

      </script>
			
			<style>
        .stripeWebhook {
          
        }
        .warning {
          background-color:orange;
				}
				#stripeWebhookDest,
				#stripeWebhookEndpoints {
					width:90%;
					box-shadow:2px 2px 3px #bbb;
					border:none;
				}

				.stripe-webhook-el {
					overflow: hidden;
					display: inline-block;
					visibility: visible !important;
					background-color: #1275ff;
					background-image: linear-gradient(#28a0e5,#015e94);
					border: 0;
					font-size: 14px;
					color: #fff;
					line-height: 30px;
					padding: 1px 13px;
					text-decoration: none;
					border-radius: 5px;
					box-shadow: 0 1px 0 rgba(0,0,0,0.2);
					user-select: none;
					cursor: pointer;
					min-height:30px;
				}
				
      </style>

			<iframe id='stripeWebhookDest' name='stripeWebhookDest' border='0'>
      </iframe>
				";
		
		
	}

	private function loadLanguage()
	{
		$lang = JFactory::getLanguage();
		$lang->load('plg_payment_stripe', JPATH_PLUGINS . '/payment/stripe', null, false, true);
	}
}
