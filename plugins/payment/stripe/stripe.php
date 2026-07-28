<?php
/**
 *  @copyright  Copyright (c) 2009-2051 FasterJoomla. All rights reserved.
 *  @license    GNU General Public License version 2, or later
 */

defined( '_JEXEC' ) or die( 'Restricted access' );
// error_reporting(E_ALL);
jimport( 'joomla.plugin.plugin' );
jimport('joomla.application.application' );


use Stripe\Stripe as Stripe;
use \Exception as Exception;
require_once JPATH_SITE . '/plugins/payment/stripe/helper.php';

class  plgPaymentStripe extends JPlugin
{
	private $stripe;
	private $stripeConnectEnabled;
	private $stripeCheckoutEnabled;
	private $fjStripePluginVersion;
	private $stripeApiVersion= '2019-08-14';
	// Stripe PHP library
	private $stripePhpLibraryVersion = '7-83-0';
	/*
	 *  1. download Stripe library from: https://github.com/stripe/stripe-php and set its permissions to 755/644
	 *  2. Add the current library to install.php's  $oldFolders
	 *  3. Change the library version above + in stripe.xml
	 *  4. Mention in README.php
	 */
	private $stripeLibraryPathFormat = JPATH_SITE.'/plugins/payment/stripe/lib%s/init.php';
	private $stripeLibraryPath;
	private $scriptLibrary = 'https://js.stripe.com/v3/'; // @NOTE also in system/stripe_button.php
	private $webhookValidatedPayload; 

	private $paymentMessage;
	private $paymentStatus;
	private $paymentIntent;
		
	function __construct(& $subject, $config)
	{
		parent::__construct($subject, $config);
		$this->stripeLibraryPath = sprintf($this->stripeLibraryPathFormat, $this->stripePhpLibraryVersion);
		$this->stripe = null;
		$this->stripeConnectEnabled = false;
		$this->stripeCheckoutEnabled = true;
		if ($this->params->get('enablecheckout','int','1')=='0') {
			$this->stripeCheckoutEnabled = false;
		}
		$minLogLevel = $this->params->get('minLogLevel','int','2');
		if (empty($minLogLevel)) {
			$minLogLevel = 2;
		}
	  plgPaymentStripeHelper::$minLogLevel = $minLogLevel;
		// this is mandatory as development errors would break the JPlugin - JEventDispatcher calls
		ini_set('display_errors', 0);

		// identify version: used to id the version with \Stripe
		// do not change the lines below they are 
		// filled in by the build tool:
		$this->fjStripePluginVersion = '3.7.0';
		// end identify version;
		$this->loadLanguage();
	
	}

	/**
	 * Load translation strings
	 *
	 * @param string $extension
	 * @param [type] $basePath
	 * @return void
	 */
	public function loadLanguage($extension = '', $basePath = JPATH_SITE)
	{
		if (empty($extension)) {
			$extension = 'plg_' . $this->_type . '_' . $this->_name;
		}
		$lang = JFactory::getLanguage();
		return $lang->load(strtolower($extension), JPATH_PLUGINS . '/' . $this->_type . '/' . $this->_name, null, false, true);
	}

	/**
	 * The stripe javascript library is loaded on other pages by the Stripe Button plugin
	 *
	 * @return void
	 */
	private function loadScriptLibrary() {
		// the Joomla api JDocument->addScript approach won't work in a payment plugin:
		if (!defined('STRIPE_JS_LOADED')){
			define('STRIPE_JS_LOADED', '1');
			return '<script src="'.$this->scriptLibrary.'"></script>';
		 } else {
			 return '';
		 }		
	}

	private function loadStyles() {
		//https://stripe.com/docs/stripe-js
		return "
			<style>
			.StripeElement {
				box-sizing: border-box;

				height: 40px;

				padding: 10px 12px;

				border: 1px solid transparent;
				border-radius: 4px;
				background-color: white;

				box-shadow: 0 1px 3px 0 #e6ebf1;
				-webkit-transition: box-shadow 150ms ease;
				transition: box-shadow 150ms ease;
			}

			.StripeElement--focus {
				box-shadow: 0 1px 3px 0 #cfd7df;
			}

			.StripeElement--invalid {
				border-color: #fa755a;
			}

			.StripeElement--webkit-autofill {
				background-color: #fefde5 !important;
			}
			</style>
		";
	}

	/**
	 * Initialize the Stripe library.
	 * If Stripe Connect is enabled and properly configured for the store, it
	 * will enable it, else rollback to the basic Stripe payment.
	 * @param unknown $tjvendor_owner
	 * @param $tjvendor_id
	 * @param $adaptiveReceiverList
	 */
	private function initStripeLibrary($tjvendor_owner, $tjvendor_id, $adaptiveReceiverList, $passedClient=false, $currency = '') {
		//Set the language in the class
		plgPaymentStripeHelper::info('init StripeLibrary');
		$config = JFactory::getConfig();
		require_once($this->stripeLibraryPath);
		$input = JFactory::getApplication()->input;
		if (empty($tjvendor_id)) {
			$tjvendor_id = $input->get('vendor_id');
		}
		
		$sandbox = $this->params->get('sandbox')?true:false;
		
		$secret = ($sandbox ? 'test' : 'live' ) . 'secretkey';
		$publishable =  ($sandbox ? 'test' : 'live' ) . 'publishablekey';
		$this->stripeConnectEnabled = false;
		$pkey = $this->params->get($publishable);
		$this->stripe = array(
			'secret_key'      => $this->params->get($secret),
			'publishable_key' => $pkey,
			'stripe_live' => $this->params->get('sandbox')?false:true,								
		);
		if ($this->params->get('enableconnect')) {
			// plgPaymentStripeHelper::debug('AdaptiveReceiverList ' . var_export($adaptiveReceiverList,true));
			if ($adaptiveReceiverList && count($adaptiveReceiverList)>1) {
				// I could also read the commission from $adaptiveReceiverList[1]
				$connectParams = $adaptiveReceiverList[1]["vendor_detail"];
				$connectParams->sandbox = $sandbox;
				if ($connectParams && $connectParams->vendorStripeLive >= 0 ) {
					$this->stripe[ 'stripe_live' ] = !$sandbox && ($connectParams->vendorsStripeLive == 1);
					$connectParams->vendor_id = $adaptiveReceiverList[1]["vendorId"];
					if (!empty($adaptiveReceiverList[1]["vendorName"])) {
						// not available as of TJVendors' 2018-october version.
						$connectParams->vendor_title = $adaptiveReceiverList[1]["vendorName"];
					}
					$connectParams->user_id = $tjvendor_owner; // fallback used for legacy compatibility
					$this->connectionInfo = $connectParams;
					$this->stripeConnectEnabled = true;
					plgPaymentStripeHelper::info('init StripeLibrary ===============> CONNECT '.$connectParams->vendorStripeLive. '-'. $connectParams->sandbox);
					$tjvendor_id = 0;
					$tjvendor_owner = 0;
				}
			}
			
			// this is an else: but even if it runs again it's fine
			// because I can both have the adaptersReceivers and the ids below.

			// fallback: if no adapterReceiversList
			if ($tjvendor_id || $tjvendor_owner) {
				// ok thransfers separately, and even retain funds in the process. The connect option is enabled.
				// let's see if the plugin is installed and enabled:
				$stripeConnectPlugin = JPluginHelper::getPlugin('system','stripe_connect');
				if (!empty($stripeConnectPlugin)) {
					// ok stripe connect is installed and enabled. Let's find out if the vendor has it
					// connected:

					// I require the client (i.e. the option now, since we're in the component itself):
					if (!$passedClient) { // WEBHOOKS read $client from the content, missing other info:
						$client = JFactory::getApplication()->input->get('client');
					} else {
						$client = 'com_'.$passedClient;
					}
					if (empty($client)) { 
						$client = JFactory::getApplication()->input->get('option');
					}
					$connectParams = JEventDispatcher::getInstance()->trigger('getConnectParams', [$tjvendor_owner, $tjvendor_id, $client, $currency]);
					if(!empty($connectParams)){
						// the Stripe Connect plugin examined the params; now we know
						// for sure that we can use it.
						$connectParams = $connectParams[0];
						if ( !empty($connectParams->vendorStripeUserId) && $connectParams->vendorStripeLive >=0) {
							// payment with connect
							plgPaymentStripeHelper::info('init StripeLibrary ===============> CONNECT '.$connectParams->vendorStripeLive. '-'. $connectParams->sandbox);
							$this->stripe[ 'stripe_live' ] = !$connectParams->sandbox;
							/*(object) array(
											'sandbox' => true,
											'vendor_id' => '2',
											'user_id' => '806',
											'vendor_title' => 'Vatican Vendor',
											'vendorStripeLive' => '1',
											'vendorStripeUserId' => 'acct_1045sU4QJHExnRqR',
											'vendorEmail' => 'yabbadabba@example.com',
											'feePercent' => '15.00',
											'feeFixed' => '0.00',
											'feeCurrency' => 0,
										)
							*/
							$this->connectionInfo = $connectParams;
							$this->stripeConnectEnabled = true;
						
						} else {
							// payment with basic stripe
							plgPaymentStripeHelper::info('init StripeLibrary ===============> BASIC ' . ($sandbox ? 'Sandbox' : 'Live'));
						}
					} else {
						// empty($connectParams)
						plgPaymentStripeHelper::info('init StripeLibrary ===============> BASIC ' . ($sandbox ? 'Sandbox' : 'Live') . ' (no connect params)');
					}
				} else {
					// empty $stripeConnectPlugin
					plgPaymentStripeHelper::info('init StripeLibrary ===============> BASIC ' . ($sandbox ? 'Sandbox' : 'Live') . ' (no connect plugin)');
				}
			} else {
				// empty $stripeConnectPlugin
				plgPaymentStripeHelper::info('init StripeLibrary ===============> BASIC ' . ($sandbox ? 'Sandbox' : 'Live') . ' (neither vendor_id nor owner)');
			}
		} else {
			// empty $stripeConnectPlugin
			plgPaymentStripeHelper::info('init StripeLibrary ===============> BASIC ' . ($sandbox ? 'Sandbox' : 'Live') . ' (Connect disabled)');
		}
		
		\Stripe\Stripe::setApiKey($this->stripe['secret_key']);

		// ref versions https://stripe.com/docs/upgrades#api-changelog
		\Stripe\Stripe::setApiVersion($this->stripeApiVersion);
		
		\Stripe\Stripe::setAppInfo("Stripe for Joomla", $this->fjStripePluginVersion . ';php'.$this->stripePhpLibraryVersion, "https://www.fasterjoomla.com/extensions/stripe-joomla-payment-plugin/");
		// @TODO Custom logger:
		// \Stripe\Stripe::setLogger($logger);
		return $pkey;
	}


	/**
	 * Return the plugin name for the user
	 * to choose in the List of Payment Gateway in the respective Components
	 * @param unknown $config
	 */
	function onTP_GetInfo($config)
	{
		if(!in_array($this->_name,$config))
			return;
		$obj 		= new stdClass;
		$obj->name 	=$this->params->get( 'plugin_name' );
		$obj->id	= $this->_name;
		return $obj;
	}

	/**
	 * Constructs the Payment form (i.e. the "buy" button)
	 * in case of On Site Payment gateways like Auth.net
	 * & constructs the Submit button in case of offsite ones like Paypal
	 * @param unknown $vars
	 * @return string
	 */
	public function onTP_GetHTML($vars)
	{
		plgPaymentStripeHelper::info('onTP_GetHTML');
		plgPaymentStripeHelper::debug("vars==============\n".var_export($vars,true)."\n-------------\n");
		
		$tjvendor_id = null;
		$publishableKey = $this->initStripeLibrary( @$vars->owner, $tjvendor_id, $vars->adaptiveReceiverList, $vars->client, $vars->currency_code);
		plgPaymentStripeHelper::info('LIBRARY INITIALIZED');
		$button = new \StdClass();
		$button->buyText = $this->formatAmount($vars);
		//$buyText = $this->formatAmount($vars);

		$jconfig  = JFactory::getConfig();
		$paymentTitle = $siteName = $jconfig->get('sitename');

		// $paymentTitle = (!empty($this->connectionInfo->vendor_title))?
		// 	$this->connectionInfo->vendor_title:
		// 	$siteName;
		if (!empty($this->connectionInfo->vendor_title)) {
			// this arises only if stripe_connect was used in quick2cart I believe, since any
			// tj-vendor based product will not provide the title.
			$paymentTitle = $this->connectionInfo->vendor_title;			
		} 

		$paymentItemDescription = str_replace('"', "'", $vars->item_name); 
		$paymentTitle = sprintf(JText::_('STRIPE_PAYMENT_TITLE'), $paymentTitle);

		
		
		$button->paymentItemDescription = $paymentItemDescription;
		$button->paymentTitle = $paymentTitle;
		
		$extraNotice = JText::_("STRIPE_PAY_NOW_EXTRA_INFO");
		
		$button->extraNotice = $extraNotice;

		$vars->button = $button;

		
		// else  {
		// 	// retrieve it from tjvendor if appropriate:
		// 		// WARNING: The following no longer works and it doesn't throw anything we can catch.
		// 		if (file_exists(JPATH_SITE . '/components/com_tjvendors/models/vendor.php')) {
		// 			try {
		// 					$vendor_id = $this->connectionInfo->vendor_id;
		// 					if ($vendor_id) {
		// 						JLoader::import('vendor', JPATH_SITE . '/components/com_tjvendors/models');
		// 						$vendorModel = JModelLegacy::getInstance('Vendor', 'TjvendorsModel');
		// 						if (method_exists($vendorModel, 'getItem')) {
		// 							// @TODO Commented doesn't work on latest TJVendor?
		// 							$vendorDetails = $vendorModel->getItem($vendor_id);
								
		// 						} else {
		// 						}
		// 					}
		// 				} catch (\Exception $e) {
		// 					$error = $e->getMessage();
		// 					plgPaymentStripeHelper::error('onTP_GetHTML ERROR retrieving vendor '.$error);
		// 					$paymentTitle = $siteName;
		// 				}
		// 			} else {
		// 				$paymentTitle = $siteName;
		// 			}
		// }
		/**
		 *  integration with Matukio:
		 *  This is really nasty. Matukio tries to skip the confirmpayment stage, or
		 *  possibly has simply wrong values here. This is not used by many other payment
		 *  systems, and for sure it was working in earlier versions.
		 */
		$input = JFactory::getApplication()->input;
		if ($input->get('option','')=='com_matukio') {
			$moreparams = "&amp;controller=ppayment&amp;pg_plugin=stripe&amp;processor=stripe&amp;uuid=".$input->get('uuid');
			$vars->submiturl = str_replace('confirmpayment', 'ppayment', $vars->submiturl).$moreparams."&amp;task=confirmpayment";
			$vars->url = str_replace('confirmpayment', 'ppayment', $vars->url).$moreparams."&amp;task=status";
			// I must also set data in the session storage here as matukio doesn't pass it!
			
			// update: even if we force the matukio flow this is still necessary
		} else {
			// on non-SEF sites it may be possible that jTicketing does not add the processor 
			// or pg_plugin attrs, so we shall:
			/*plgPaymentStripeHelper::info('Current submiturl=> processor'.$vars->submiturl);
			if (strpos($vars->submiturl, '?')===false) {
				$vars->submiturl .= '?';
			} else  {
				$vars->submiturl .= '&amp;';
			} 
			if (strpos($vars->submiturl, 'processor')===false) {
				$vars->submiturl .= 'processor=stripe&amp;';
			}
			if (strpos($vars->submiturl, 'pg_plugin')===false) {
				$vars->submiturl .= 'pg_plugin=stripe';
			}*/
		}
		$session = JFactory::getSession();
			$session->set('payment_submitpost',$vars);
		
		// plgPaymentStripeHelper::info('returning Stripe payment button...');

		if ($this->stripeCheckoutEnabled) {
		  return $this->showCheckout($vars, $publishableKey);
		} else {
			return $this->showPaymentIntent($vars, $publishableKey);
		}
	}

	/**
	 * The following functions take different paths based on the technology chosen.
	 *
	 * @param [type] $vars
	 * @return void
	 */
	private function showCheckout($vars, $publishableKey) {
		plgPaymentStripeHelper::debug('showCheckout-------------');
		if (strlen($vars->submiturl)>0 ) {
			if (strpos($vars->submiturl, 'http') !== 0) {
				$vars->submiturl = JUri::base(false) . ltrim($vars->submiturl,'/');
			}
		}

		if (!empty($vars->cancel_return) ) {
			if (strpos($vars->cancel_return, 'http') !== 0) {
				$vars->cancel_return = JUri::base(false) . ltrim($vars->cancel_return,'/');
			}
		} else {
			$vars->cancel_return = $vars->submiturl . '&payment_cancelled=1';
		}

		$stripeCallbackUrlSuccess = JUri::base(false) .
				'index.php?action=stripepayment_confirm&paymentStatus=success&session_id={CHECKOUT_SESSION_ID}&componentUrl='.
				urlencode($vars->submiturl);
				
		$stripeCallbackUrlCancel = JUri::base(false) .
				'index.php?action=stripepayment_confirm&paymentStatus=cancel&componentUrl='.
				urlencode($vars->cancel_return);
		
		// sofort:only enable if currency is 'eur'
		$paymentMethodTypes = ['card'];

		if ($this->params->get('payment_sofort','int','0')=='1') {
			$paymentMethodTypes[]  = 'sofort';
		}

		if ($this->params->get('payment_ideal','int','0')=='1') {
			$paymentMethodTypes[]  = 'ideal';
		}

		if ($this->params->get('payment_p24','int','0')=='1') {
			$paymentMethodTypes[]  = 'p24';
		}
		
		if ($this->params->get('payment_giropay','int','0')=='1') {
			$paymentMethodTypes[]  = 'giropay';
		}
		

		if ($this->params->get('payment_eps','int','0')=='1') {
			$paymentMethodTypes[]  = 'eps';
		}

		if ($this->params->get('payment_bancontact','int','0')=='1') {
			$paymentMethodTypes[]  = 'bancontact';
		}

		if ($this->params->get('payment_fpx','int','0')=='1') {
			$paymentMethodTypes[]  = 'fpx'; 
		}

		if ($this->params->get('payment_alipay','int','0')=='1') {
			$paymentMethodTypes[]  = 'alipay';
		}
$paymentIdentification = array();
$paymentIdentification["vendor_id"] = @$vars->vendor_id;
$paymentIdentification["client"] = @$vars->client;
$paymentIdentification["owner"] = @$vars->owner; // the user id i.e. 806
$paymentIdentification["order_id"] = @$vars->order_id;

// Checkout Session docs: https://stripe.com/docs/api/checkout/sessions/object
		$sessionOptions = [
			'payment_method_types' => $paymentMethodTypes,
			'mode' => 'payment', //subscription, setup
			//'payment_intent'=> $paymentIntent->id,
			'line_items' => [[
				'name' => $vars->item_name,
				'description' => $vars->button->paymentItemDescription,
				// 'images' => ['https://example.com/t-shirt.png'],
				'amount' => (int)round($vars->amount * 100),
				'currency' => strtolower( $vars->currency_code),
				'quantity' => 1,
			]],
			'client_reference_id' => isset($vars->order_id)?$vars->order_id:0, /// warning: cannot be alphanumeric.
			// 'customer' => $vars->user_id?$vars->user_id:1,
			'customer_email' => $vars->user_email,
			'metadata' => $paymentIdentification,
			
			'success_url' => $stripeCallbackUrlSuccess,
			'cancel_url' => $stripeCallbackUrlCancel,
			];

		switch ($this->params->get('request_for_fraud')) {
			case 'address': 
				$sessionOptions['billing_address_collection'] = 'required';
				break;
		}


			$connectOptions = false;
			if ($this->stripeConnectEnabled && !empty($this->connectionInfo->vendorStripeUserId)) {
				// read TJVendor live commission if available:
					$commission = 0;
					if ($vars->commision) { // not a typo
						$commission = 1.0*$vars->commision; // not a typo, it's spelled wrong
					} else {
						if ($this->connectionInfo->feePercent>0) {
							// feePercent is 15.00 = 15% hence no need to multiply * 100
							
							$commission = round($vars->amount * $this->connectionInfo->feePercent )/100;
						} else if ($this->connectionInfo->feeFixed>0) {
							// feePercent is 15.00 = 15% hence no need to multiply * 100
							$commission = round( $this->connectionInfo->feeFixed*100)/100;
						}
					}


					// if ($commission>0) { WRONG: connect can be used with NO commission!
						$grossPrice = $vars->amount;
				
						// application fee = commission in cents:
						$commissionValue =  $commission;
				
						// there could still be a fixed commission from the vendor options:
						if ($commissionValue==0) {
							if ($grossPrice < $this->stripe->tjvendors_fee_fixed){
								$commissionValue = $this->stripe->tjvendors_fee_fixed;
							} else {
								// $commissionValue = $grossPrice;
							}
						}
						plgPaymentStripeHelper::debug("commission: $commissionValue, stripe:\n\n".var_export($this->stripe,true));
				
						$commissionCents = (int)round($commissionValue * 100);

						// if (false && 'enableConnect') {
								// 	$sessionOptions['payment_intent_data'] =  [[
								// 		'application_fee_amount' => 5,
								// 	]];

								// }
						//payment_intent_data[application_fee_amount]=123
						// payment_intent_data[transfer_data][destination]={{CONNECTED_STRIPE_ACCOUNT_ID}}

						// THIS WORKS BUT STRIPE DOES NOT CONNECT
						// $sessionOptions['payment_intent_data'] = array(
						// 	'application_fee_amount' => $commissionCents,
						// );

						// WITH THIS, THE BUTTON IS NOT EVEN SHOWN
						// $sessionOptions['application_fee_amount'] = $commissionCents;

						// https://github.com/stripe-samples/connect-destination-charge-checkout/blob/ef83d57f326b16dbb790e519051f1b6f58176cf4/server/php/index.php
						$sessionOptions['payment_intent_data'] =  array(
							'application_fee_amount' => $commissionCents,
							'transfer_data' => [
								'destination' => $this->connectionInfo->vendorStripeUserId,
							],
						);

						//$connectOptions =  array('stripe_account' => $this->connectionInfo->vendorStripeUserId);	
					// }
		}


		
		plgPaymentStripeHelper::debug('sessionOptions----------------------------');
		plgPaymentStripeHelper::debug(var_export($sessionOptions, true));
		plgPaymentStripeHelper::debug('connectOptions----------------------------');
		plgPaymentStripeHelper::debug(json_encode($connectOptions, JSON_PRETTY_PRINT));
		plgPaymentStripeHelper::debug('end----------------------------');
		
		if ($connectOptions !== false) { // stripe connect configured and commission applied:

			$stripeSession = \Stripe\Checkout\Session::create($sessionOptions, $connectOptions);
		} else {
			$stripeSession = \Stripe\Checkout\Session::create($sessionOptions);
		}
		
		plgPaymentStripeHelper::debug('Session created: '.$stripeSession->id);

		srand($this->make_seed());
		$index = rand();
		
		$form = sprintf("
				
				<style>
				.stripe-button-el {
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

				<button id='card-button_%1\$x' class='stripe-button-el'>
					%4\$s
				</button>
				<div id='card-errors_%1\$x' role='alert'></div>

				<script>
					
				var fj_stripe;
				
				function checkoutOnLoad_%1\$x() {
					console.log('Stripe page loading');
					fj_stripe = fj_stripe || Stripe('%2\$s');
					var payButton = document.getElementById('card-button_%1\$x');
					console.log('paybutton %1\$x:', payButton);
					payButton.onclick= startStripeCheckout_%1\$x;
				}

				function startStripeCheckout_%1\$x() {
					fj_stripe.redirectToCheckout({
						sessionId: '%3\$s'
					}).then(function (result) {
						console.log('Checkout returned %1\$x', result);
						var displayError = document.getElementById('card-errors_%1\$x');
						if (result.error) {
							displayError.textContent = result.error.message;
							console.error('Checkout start error _%1\$x:', result.error);
						}
					});
				}
				checkoutOnLoad_%1\$x();
			</script> 				
			",
			$index,
			$publishableKey, 
			$stripeSession->id,
			$vars->button->buyText
		);
		return $form;
	}

	private function make_seed()
	{
		list($usec, $sec) = explode(' ', microtime());
		return $sec + $usec * 1000000;
	}

	/**
	 * This is invoked by the Stripe button plugin upon receiving the
	 * https:// ... /?action=stripepayment_setup_webhook
	 *
	 * @return void
	 */
	public function handleSetupWebhookConnectStripe() {
		$this->handleSetupWebhookStripe(true);
	}
	public function handleSetupWebhookStripe($connect = false) {

		$publishableKey = $this->initStripeLibrary(null, null, null);
		plgPaymentStripeHelper::info('LIBRARY INITIALIZED handleSetupWebhookStripe');
		$connectStr = 'false';
		if ($connect ) {
			$connectStr = 'true';
			// $endpointUrl = JUri::base(false).'index.php?action=stripepayment_webhook_connect';
			$endpointUrl = JUri::base(false).'index.php?action=stripeconnect_setup_vendor';
			
			$endpoint = \Stripe\WebhookEndpoint::create([
				"url" => $endpointUrl,
				"enabled_events" => ["account.updated"],
				"description"=> "Stripe Connect for Joomla on ".JUri::base(false),
				"connect" => true
			]);
		} else {
			$endpointUrl = JUri::base(false).'index.php?action=stripepayment_webhook';
			$endpoint = \Stripe\WebhookEndpoint::create([
				"url" => $endpointUrl,
				"enabled_events" => ["checkout.session.completed", "checkout.session.async_payment_succeeded", "checkout.session.async_payment_failed"],
				"description"=> "Stripe for Joomla on ".JUri::base(false)
			]);
		}
		plgPaymentStripeHelper::info('webHook set: '.$endpointUrl);
		$html = ["<h3>Webhook set</h3>"];
		//var_dump($endpoint);
		$html[] = "<ul>";
		$html[] = "<li>id: ".$endpoint->id;
		$html[] = "<li>events: ".join(',',$endpoint->enabled_events);
		$html[] = "<li>Status: ".$endpoint->status;
		$html[] = "<li>Url: ".$endpoint->url;
		$html[] = "<li>Secret: ".$endpoint->secret;
		$html[] = "</ul>";
	
		$html[] = sprintf("
			<script>
				if (window.parent && window.parent.updateSecret) {
					console.log('setting secret', '%2\$s');
					window.parent.updateSecret(%s, '%s', %s); 
				}
			</script>
		", $endpoint->livemode?'true':'false',
		 $endpoint->secret,
		 $connectStr);

		echo join("\n", $html);
		// now store endpoint secret in the Stripe plugin params.
		$this->params->set('webhook_secret', $endpoint->secret);
		die();
		return false;
	}

		/**
	 * This is invoked by the Stripe button plugin upon receiving the
	 * https:// ... /?action=stripepayment_setup_list_webhooks
	 * see https://stripe.com/docs/api/webhook_endpoints/list
	 *
	 * @return void
	 */
	public function handleListWebhooksStripe() {
		$publishableKey = $this->initStripeLibrary(null, null, null);
		plgPaymentStripeHelper::info('LIBRARY INITIALIZED handleListWebhooksStripe');
		$webhooks = \Stripe\WebhookEndpoint::all(['limit' => 20]);
		$html = ['<h3>Active webhooks</h3>
			<style>
			body {
				font-family:"Helvetica Neue", Helvetica, Arial, sans-serif;
				font-size:13px;
				line-height:18px;
				color:#333;
			}
				li.enabled {color:#008020;}
				li.disabled {color:#802000;}
				.swh_status {font-weight:bold;}
				.swh_status.Live {color:green;}
				.swh_status.Sandbox {color:orange;}
				
			.webhook {
				color:333;
				font-family:monospace;
			}

			.stripe-webhook-delete {
				min-height:20px;
				display: inline-block;
				color: #fff;
				line-height: 20px;
				padding: 1px 13px;
				text-decoration: none;
				border-radius: 5px;
				box-shadow: 0 1px 0 rgba(0,0,0,0.2);
				user-select: none;
				cursor: pointer;
				background-color:#b60707;
				background-image: linear-gradient(#b60707,#6b0404);					
			}
			</style>
			<ul>'];
		foreach($webhooks as $webhook) {
			// I will just use $webhook->id to retrieve its secret i.e. "we_123123123..."
			$webhook_endpoint = \Stripe\WebhookEndpoint::retrieve($webhook->id);
			$style = ($webhook_endpoint->status=='enabled')?'enabled':'disabled'; 
			$live = ($webhook_endpoint->livemode)?'Live':'Sandbox';
			$deleteUrl = JUri::base(false).'index.php?action=stripepayment_setup_delete_webhook&webhook_id='.$webhook_endpoint->id;
			$created = date("Y-m-d", $webhook_endpoint->created);
			// the Stripe webhooks may be related to other websites
			if (strpos($webhook_endpoint->url, JUri::base(false)) === 0) {
				$html[] = sprintf('<li class="%s" title="Webhook id: %s url: %s"><span class="description">%s</span> %s <span class="swh_status %s">%s</span> 
						<div>Webhook <span class="webhook">(%s)</span><br>
						<a href="%s" target="stripeWebhookEndpoints" class="stripe-webhook-delete">delete</a></div></li>
					',
					$style,				
					$webhook_endpoint->id,
					$webhook_endpoint->url,
					$webhook_endpoint->description,
					$created,
					$live,
					$live,				
					join(',', $webhook_endpoint->enabled_events),
					$deleteUrl
				);
			}
		}
		$html[] = '</ul>';		
		echo join("\n", $html);
		die();
		return false;
	}

		/**
	 * This is invoked by the Stripe button plugin upon receiving the
	 * https:// ... /?action=stripepayment_setup_list_webhooks
	 * see https://stripe.com/docs/api/webhook_endpoints
	 *
	 * @return void
	 */
	public function handleDeleteWebhookStripe($webhookId) {
		$publishableKey = $this->initStripeLibrary(null, null, null);
		plgPaymentStripeHelper::info('LIBRARY INITIALIZED handleDeleteWebhookStripe '.$webhookId);
		if ($webhookId) {
		$endpoint = \Stripe\WebhookEndpoint::retrieve($webhookId);
		$endpoint->delete();
			echo "true";
		} else {
			echo "false";
		}
		//stripeWebhookEndpoints' src='/?action=stripepayment_setup_list_webhooks
		$application = JFactory::getApplication();
		$application->redirect(JUri::base(false).'index.php?action=stripepayment_setup_list_webhooks');
			
		//die();
		return false;
	}

	/**
	 * https://stripe.com/docs/api/payment_intents/create
	 * 
	 * Supports Connect: application_fee_amount on_behalf_of
	 *
	 * @param [type] $vars
	 * @return void
	 */
	private function createPaymentIntent($vars, $publishableKey) {
		
		$intent = \Stripe\PaymentIntent::create([
			'amount' => round($vars->amount*100),
			'currency' => $vars->currency_code,
			'description' => $vars->button->paymentItemDescription,
			'payment_method_types' => ['card'],
			'receipt_email' => $vars->user_email,
		]);
		return $intent;
	}

	/**
	 * Payment Intent is the most complete implementation
	 *
	 * @param [type] $vars
	 * @return void
	 */
	private function showPaymentIntent($vars) {
		plgPaymentStripeHelper::debug('Stripe Payment Intent >>>>>>>>>><');
		plgPaymentStripeHelper::debug(var_export($vars, true));
		
		$button = $vars->button;
		$intent = $this->createPaymentIntent($vars);		

		$form = $this->loadScriptLibrary() .
			$this->loadStyles() .
			sprintf(
				'
				<div class="fjs_outer">
					<div class="fjs_group">
						<label for="cardholder-name">Name</label>
						<input id="cardholder-name" type="text">
					</div>
					<div class="fjs_group">
						<label for="card-element">Card</label>
						<div id="card-element"></div>
					</div>
					<div class="fjs_group">
						<button id="card-button" data-secret="%s">
							%s
						</button>
					</div>
					<div class="fjs_group">
						<div id="card-errors" role="alert"></div>
					</div>
				</div>
				', 
				$intent->client_secret,
				$button->buyText
			);

		// 	'
		// 		<form action="/charge" method="post" id="payment-form">
		// 			<div class="form-row">
		// 				<label for="card-element">
		// 					Credit or debit card
		// 				</label>
		// 				<div id="card-element">
		// 					<!-- a Stripe Element will be inserted here. -->
		// 				</div>

		// 				<!-- Used to display form errors -->
		// 				<div id="card-errors" role="alert"></div>
		// 			</div> 

		// 			<input type="submit" class="submit" value="Submit Payment">
		// 		</form>
		// ';
		// cannot use Joomla api in payment plugins:
		// $document = JFactory::getDocument();
		// $document->addScriptDeclaration(
			// https://stripe.com/docs/stripe-js/elements/migrating
			// AND
			// https://stripe.com/docs/payments/payment-intents/migration#elements


		if (!empty($button->extraNotice)) {
			$form .= "<div class='extranotice'>".$button->extraNotice."</div>";
		}			

		$form .= sprintf(
			"
			<script>
			var fj_stripe;
			var fj_elements;
			var fj_card;

			window.onload = onLoad;

			function onLoad() {
				console.log('executing onload');
				fj_stripe = Stripe('%s');
				fj_elements = fj_stripe.elements();
				fj_card = fj_elements.create('card', {
					'style': {
						'base': {
							// 'fontFamily': 'Arial, sans-serif',
							// 'fontSize': '16px',
							'color': '#C1C7CD',
						},
						'invalid': {
							'color': 'red',
						},
					}
				});
	
				// Add an instance of the card UI component into the #card-element <div>
				fj_card.mount('#card-element');
				handleErrors();
				handleClick();
			};

			function handleErrors() {
				fj_card.addEventListener('change', function(event) {
					var displayError = document.getElementById('card-errors');
					if (event.error) {
						displayError.textContent = event.error.message;
					} else {
						displayError.textContent = '';
					}
				});				
			}

			function handleClick() {
				var cardholderName = document.getElementById('cardholder-name');
				var cardButton = document.getElementById('card-button');
				var cardElement = document.getElementById('card-element');
				var clientSecret = cardButton.dataset.secret;
				console.log('1114', cardholderName, cardButton, clientSecret);

				cardButton.addEventListener('click', function(ev) {
					fj_stripe.handleCardPayment(
						clientSecret, cardElement, {
							payment_method_data: {
								billing_details: {name: cardholderName.value}
							}
						}
					).then(function(result) {
						var errorElement = document.getElementById('card-errors');
						if (result.error) {
						  
							errorElement.textContent = result.error.message;
							console.error('Stripe Err Msg:', result.error.message);
						} else {
							// The payment has succeeded. Display a success message.
							errorElement.textContent = 'Payment successful 1115';
						}
					});
				});
			}
			</script>
			",  $publishableKey);
			
			return $form;
	}

	/**
	 * The following functions take different paths based on the technology chosen.
	 * The old approach is kept in showV1 for future reference. V1 does NOT support SCA
	 *
	 * @param [type] $vars
	 * @return void
	 */
	private function showV1($vars) {
		$addressAttr = $zipCodeAttr = '';
		switch ($this->params->get('request_for_fraud')) {
			case 'zip':
				$zipCodeAttr = 'data-zip-code="true"';
				break;
			case 'address': 
				$addressAttr = 'data-billing-address="true"';	
				break;
		}
		$localizationAttr = 'data-locale="auto"';
		$paymentTitle = 'Order on '.$paymentTitle;
		//@TODO v1  <script type="text/javascript" src="https://js.stripe.com/v3/"></script>
		
		$form  = sprintf(
			'<form action="%s" method="post">
			<script src="https://button.stripe.com/v2/button.js" class="stripe-button"
					data-key="%s"
					data-amount=%s
					data-currency="%s"
					data-description="%s"
					data-name="%s"
					data-email="%s"
					data-label="%s"
					%s %s %s></script>
			</form>',
			$vars->submiturl,
			$this->stripe['publishable_key'],
			round($vars->amount*100),
			$vars->currency_code,
			$paymentItemDescription,
			$paymentTitle,
			$vars->user_email,
			$buyText,
			$zipCodeAttr , $addressAttr, $localizationAttr
			);

		if (!empty($extraNotice)) {
			$form .= "<div class='extranotice'>".$extraNotice."</div>";
		}

		// v3 Elements implementation
		// https://stripe.com/docs/stripe-js/elements/migrating
		// https://stripe.com/docs/payments/payment-intents/web#creating

	}

	private function formatAmount($vars) {
		$buyText = JText::_("STRIPE_PAY_NOW");
		// only when the sandbox is enabled, we'll show a different button to let the user know the payment kind.
		if ($this->params->get('sandbox')) {
			$buyText = JText::_("STRIPE_PAY_NOW_BASIC");
			if ($this->stripeConnectEnabled) {
				$buyText = JText::_("STRIPE_PAY_NOW_CONNECT");
			}
		}

		switch($vars->currency_code) {
			case 'EUR': $format = '%s€'; break;
			case 'GBP': $format = '£ %s'; break;
			case 'USD': $format = '$ %s'; break;
			default: $format='%s '.$vars->currency_code;
		}

		$amount = sprintf($format, number_format($vars->amount,2));

		$buyText = str_ireplace('%AMOUNT%', $amount, $buyText);

		return $buyText;	
	}

	/**
	 * This handles the Stripe webhook;
	 * Ideally, we should simply load the Stripe session, add a field to state it's payed and a reference;
	 * 
	 * The webhook is setup by stripepayment_setup_webhook
	 *
	 * @return void
	 */
	public function handlePaymentWebhookStripe() {
		$input = JFactory::getApplication()->input;
		$vars = $input->getArray();
		$body = @file_get_contents('php://input');

		plgPaymentStripeHelper::debug('WEBHOOK handlePaymentWebhookStripe secret' );
		
		// parse the webhook payload to retrieve the metadata->client, owner, order_id:
		try {
			$eventData = json_decode($body);
		} catch (exception $e) {
			plgPaymentStripeHelper::error('Webhook invalid data'. json_encode($e));
			http_response_code(400);
			return;
		}

		$meta = $eventData->data->object->metadata;
		$this->initStripeLibrary($meta->owner, @$meta->vendor_id, null, $meta->client,$eventData->data->object->currency);
		
		if ($this->stripe['stripe_live']) {
			$endpoint_secret = $this->params->get('webhook_secret_live'); // 'whsec_...';
	  } else {
			$endpoint_secret = $this->params->get('webhook_secret_sandbox'); // 'whsec_...';
		}
		// plgPaymentStripeHelper::debug('WEBHOOK handlePaymentWebhookStripe secret=' .$endpoint_secret );
		
		// first of all, ensure the request is coming from Stripe:
			// https://stripe.com/docs/payments/checkout/fulfillment#webhooks
		$sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'];
		$event = null;
		try {
			$event = \Stripe\Webhook::constructEvent(
				$body, $sig_header, $endpoint_secret
			);
			plgPaymentStripeHelper::info('WEBHOOK event VALID '.json_encode($event, JSON_PRETTY_PRINT));
		} catch(\UnexpectedValueException $e) {
			// Invalid payload
			plgPaymentStripeHelper::error('Stripe Webhook UnexpectedValueException '.$e);
			http_response_code(400);
			exit();
			return false;
		} catch(\Stripe\Error\SignatureVerification $e) {
			// Invalid signature 
			plgPaymentStripeHelper::error('Stripe Webhook Invalid signature '.$e);
			http_response_code(400);
			exit();
			return false;
		} catch(\Stripe\Exception\SignatureVerificationException $e) {
			// Invalid signature : signature most likely checked with the wrong pk_ & sk_ keys
			// very likely scenario in connect
			plgPaymentStripeHelper::error('Stripe Signature Verification Exception '.$e);
			http_response_code(400);
			exit();
			return false;
		} catch(\Exception $e) {
			// Other error
			plgPaymentStripeHelper::error('Stripe Webhook Error '.$e);
			http_response_code(400);
			exit();
			return false;
		} 
	
		switch ($event->type) {
			case 'checkout.session.completed':
				$this->checkoutCompleted($eventData, $body);
			break;
						
			case 'checkout.session.async_payment_succeeded':
				$this->checkoutPaymentSucceeded($eventData, $body, $event, true);
			break;

			case 'checkout.session.async_payment_failed':
				$this->checkoutPaymentSucceeded($eventData, $body, $event, false);
			break;
			default: 
				plgPaymentStripeHelper::error('Unexpected Webhook type: ' . $event->type);
		}
						
		header( 'Content-Type:' );
		
		exit();
		return false;
	}
	
	/**
	 * Stripe webhook endpoint checkout.session.completed
	 *
	 * @param [type] $eventData
	 * @param [bool] $succeeded
	 * @return void
	 */
	function checkoutPaymentSucceeded($eventData, $body, $event, $succeded) {
		plgPaymentStripeHelper::debug("checkoutPaymentSucceeded".str_repeat('-',80).'\n'.str_repeat('-',80).'\n');
	
		$tmpFile = $this->getTempFolder() . $eventData->data->object->id.'_'.$event->type;
		file_put_contents($tmpFile, $body);
		plgPaymentStripeHelper::debug("Saved $event->type session to ".$tmpFile);
		$status = strtolower($eventData->data->object->payment_status);
		plgPaymentStripeHelper::debug("PUT TO $status");
		if (in_array($status, ['paid', 'unpaid'])) {
			$this->updateOrderStatusFromWebhook($status, $eventData);
		}
	}

	function updateOrderStatusFromWebhook($status, $data) {
			plgPaymentStripeHelper::debug('updateOrderStatusFromWebhook ---------------');
			$db = JFactory::getDbo();
			$newStatus = 'P';
			$payment_received_date = 'null';
			if ($status == 'paid' ) {
				$newStatus = 'C';
				$payment_received_date = 'NOW()';
			}
			// we don't know the component.
			// $data->data->object->payment_intent = 'pi_1Hpd764QJHExnRqRHvL6VeX3';
			$paymentIntent = $db->quote($data->data->object->payment_intent);
			if (file_exists(JPATH_ROOT . '/components/com_jgive/jgive.php')) {
				try {
				// update ignore `test_jg_orders` set status='C' where transaction_id ='pi_1HrAkE4QJHExnRqRIgSZMZ3p'
					$query = "update ignore `#__jg_orders` set status='$newStatus', payment_received_date = $payment_received_date where transaction_id = $paymentIntent";
					$result = $db->setQuery($query)->execute();
					if (!$result) {
						plgPaymentStripeHelper::warning('updateOrderStatusFromWebhook DB failed query '.$query);
					}
					else {
						plgPaymentStripeHelper::debug('ok' . json_encode($result, JSON_PRETTY_PRINT));
					}
					plgPaymentStripeHelper::debug('updateOrderStatusFromWebhook DB id');
					$query = "select id from `#__jg_orders` where transaction_id = $paymentIntent";
					$id = $db->setQuery($query)->loadResult();
					plgPaymentStripeHelper::debug('updateOrderStatusFromWebhook DB id = '.$id);
					if ($id) {
						
						JPluginHelper::importPlugin('system');
						plgPaymentStripeHelper::debug('updateOrderStatusFromWebhook DB plugin imported');
						// Call the plugin and get the result						
						Factory::getApplication()->triggerEvent('OnAfterJGivePaymentUpdate', [$id]);
						plgPaymentStripeHelper::debug('updateOrderStatusFromWebhook DB dispatcher triggered');
					}
				} catch (exception $e) {
					plgPaymentStripeHelper::error('updateOrderStatusFromWebhook DB error _jg_orders '.$e);
				}
			}

			if (file_exists(JPATH_ROOT . '/components/com_jticketing/jticketing.php')) {
				try {
				// update ignore `test_jg_orders` set status='C' where transaction_id ='pi_1HrAkE4QJHExnRqRIgSZMZ3p'
					$query = "update ignore `#__jticketing_order` set status='$newStatus', cdate = $payment_received_date, mdate = $payment_received_date where transaction_id = $paymentIntent";
					//plgPaymentStripeHelper::debug('updateOrderStatusFromWebhook '.$query);
					$result = $db->setQuery($query)->execute();
					if (!$result) {
						plgPaymentStripeHelper::warning('updateOrderStatusFromWebhook DB failed query '.$query);
					}
					else {
						plgPaymentStripeHelper::debug('ok');
					}
				} catch (exception $e) {
					plgPaymentStripeHelper::error('updateOrderStatusFromWebhook DB error _jticketing_order '.$e);
				}
			}		
	}

	/**
	 * Stripe webhook endpoint checkout.session.completed
	 *
	 * @param [type] $eventData
	 * @return void
	 */
	function checkoutCompleted($eventData, $body) {
		// now we should invoke a callback in tjvendor to store the relevant info
		// but the TJVendor implementation does not allow this.
		// We have a little problem; Stripe initialisation here may use the wrong key in 
		// connect scenarios, since we have no real data available; only the order number, 
		// but we don't even know the component which was used.
		// the session.id is the only useful key, so we'll store a temp file with the event's contents;
		// then, in the redirect from Stripe, we'll have all our variables available and 
		// we'll repopulate the $vars ;
		$tmpFile = $this->getTempFolder() . $eventData->data->object->id;
		file_put_contents($tmpFile, $body);
		plgPaymentStripeHelper::debug('saved session to '.$tmpFile);

	}

function  getTempFolder() {
	$stripeTemp= rtrim($this->params->get('tempfolder','/tmp/stripe'), '/') . '/';
	$application = JFactory::getApplication();
	if (!\file_exists($stripeTemp)) {
		$application->enqueueMessage(JText::_("STRIPE_TEMP_NOT_EXISTS"). ': '. $stripeTemp, 'error');
	}
	
	return $stripeTemp;
}

	/**
	 * This is invoked by a system plugin (stripe_button most likely) to complete the 
	 * order initiated by a third party component such as JGive or JTicketing.
	 * 
	 * 	$stripeCallbackUrlSuccess = JUri::base(false) .
				'?action=stripepayment_confirm&paymentStatus=success&session_id={CHECKOUT_SESSION_ID}&componentUrl='.
				urlencode($vars->submiturl);
		
			$stripeCallbackUrlCancel = JUri::base(false) .
				'?action=stripepayment_confirm&paymentStatus=cancel&session_id={CHECKOUT_SESSION_ID}&componentUrl='.
				urlencode($vars->cancel_return);
			
	 *
	 * @return void
	 */
	function handlePaymentConfirmComponent1() {
		plgPaymentStripeHelper::debug('--------__=======handlePaymentConfirmComponent1===========___--------------');
		// plgPaymentStripeHelper::debug('--------__=======GET===========___--------------');
		// plgPaymentStripeHelper::debug(var_export($_GET, true));
		// plgPaymentStripeHelper::debug('--------__=======POST===========___--------------');
		// plgPaymentStripeHelper::debug(var_export($_POST, true));
		// plgPaymentStripeHelper::debug('--------__=======SESSION=======___--------------');
		$session = JFactory::getSession();
		
		plgPaymentStripeHelper::debug('--------__==================___--------------');

		$input = JFactory::getApplication()->input;
		
		$url = $input->get('componentUrl', '', 'RAW');
		if (!empty($url)) {
			$url = str_replace('&amp;', '&', $url);
			plgPaymentStripeHelper::debug('Retrieve and set data into session:'. $url);
		}

		// ATTEMPT to handle JTicketing 3.3 sending processor_= instead of processor= variable
		if($input->get('processor','')=='') {
			$processor = 	$input->get('processor_','stripe');
			$input->set('processor', $processor);
			$input->set('componentUrl', $input->get('componentUrl', '', 'RAW') . '&processor='.$processor);
			$url .= '&processor='.$processor;
		}

		if (strpos($url, 'stripebutton_confirm')) {
			$this->handlePaymentConfirmButton1();
			return;
		}



		$newPaymentStatus = $input->get('paymentStatus'); // cancel || success
		switch($paymentStatus = $input->get('paymentStatus')) {
			case 'cancel': $order_id = 0;
					break;
			case 'success': 
				// please note, in case of Sofort and others, this may still leave the order pending.
				$stripeHookResponseData = $this->retrieveResponse($input->get('session_id'));
					$stringOrder = $stripeHookResponseData->data->object->client_reference_id;	// orderid:
					$stringOrder = preg_replace('/^.*?([0-9]+).*?/', '\1', $stringOrder);
					$order_id = (int)$stringOrder;
					$session = JFactory::getSession();
					$session->set('payment_submitpost',$stripeHookResponseData);//->data->object);
					//$session->set('stripe_payment_status','paid');//->data->object);
					$newPaymentStatus = $stripeHookResponseData->data->object->payment_status;
					$session->set('stripe_payment_status',	$newPaymentStatus);// paid | unpaid
					
					$session->set('JT_orderid', $order_id);
					$session->set('orderid', $order_id);
					$session->set('order_id', $order_id);
			
					plgPaymentStripeHelper::debug('  ORDERID:'.$order_id);//json_encode($stripeHookResponseData->data->object));
				
					break;
			case 'default': 
				plgPaymentStripeHelper::error("An unexpected call was received on the webhook endpoint $paymentStatus");
		}

	

		plgPaymentStripeHelper::debug('HCC1 redirecting to:'. $url);

		$this->handleRedirect($newPaymentStatus, $url, $order_id, false); 
		//exit() || die();
	}

	function handleRedirect($newPaymentStatus, $url, $order_id, $button = false) {
		// NIET!!! can't redirect from here since we have no POST data
		// and the components not ALWAYS check if  payment_submitpost is in session.
		// result? nothing works throwing the dreaded error message "SOME_ERROR_OCCURRED !!!
		// this redirect is hence abandoned:
		// JFactory::getApplication()->redirect($url);
		$input = JFactory::getApplication()->input;
		$html = file_get_contents(__DIR__ . '/assets/redirect.html');
		// stripe redirect url usually contains either of:
		// - view=order&layout=cancel&processor=stripe
		// - task=payment.confirmpayment&orderid=343&processor=stripe
		if (in_array(strtolower($newPaymentStatus), ['paid','unpaid'] )) {
			$statusText = JText::_('STRIPE_REDIRECT_STATUS_'. strtoupper($newPaymentStatus));
		} else {
			$statusText = $newPaymentStatus;
		}
		$styleText = 'status_'.strtolower($newPaymentStatus);
		$search = ['%STRIPE_REDIRECT_WAITING%', 
		'%STRIPE_REDIRECT_URL%',
		 '%STRIPE_SESSION_ID%', 
		 '%STRIPE_ORDER_ID%', 
		 '%STRIPE_PAYMENT_STATUS%',
			'%STRIPE_PAYMENT_STYLE%'];
			
		$replace = [
			JText::_('STRIPE_REDIRECT_WAITING'), 
			$url,  
			$input->get('session_id'),  
			$order_id, 	
			$statusText, 
			$styleText];

		if ($button === false) {
			$search[] = '%STRIPE_BUTTON_ID%';
			$replace[] = 	'';
			$search[] = '%STRIPE_BUTTON_FINAL_URL%';
			$replace[] = 	'';
		} else {
			$search[] = '%STRIPE_BUTTON_ID%';
			$replace[] = 	$input->get('button_id');
			$search[] = '%STRIPE_BUTTON_FINAL_URL%';
			$replace[] = 	'stripe_final';

		}

		$html = str_replace($search, $replace, $html);
		
		echo $html;
		die();
	}

function retrieveResponse($transactionId) {
	$tmpFile =$this->getTempFolder(). $transactionId;
					plgPaymentStripeHelper::debug('session loaded, '.$tmpFile);
					$stripeHookResponse = file_get_contents($tmpFile);
					// the temporary file is deleted in handleProcessSubmit() - unless you're in debug mode.
					return json_decode($stripeHookResponse);
}

	function handlePaymentConfirmButton1() {
		plgPaymentStripeHelper::debug('--------__=======handlePaymentConfirmButton1===========___--------------');
		$input = JFactory::getApplication()->input;
		
		//plgPaymentStripeHelper::debug('--------__=======GET===========___--------------');
		//plgPaymentStripeHelper::debug(var_export($_GET, true));
		//	plgPaymentStripeHelper::debug('--------__=======POST==========___--------------');
		//	plgPaymentStripeHelper::debug(var_export($_POST, true));
		//plgPaymentStripeHelper::debug('--------__=======SESSION=======___--------------');
		$session = JFactory::getSession();
		$url = $input->get('componentUrl','','RAW');

		//TESTING....https://stripe.bevirosso.it/index.php?action=stripebutton_confirm&button_id=1&returnurl=aHR0cHM6Ly9zdHJpcGUuYmV2aXJvc3NvLml0Lw==&currentUrl=aHR0cHM6Ly9zdHJpcGUuYmV2aXJvc3NvLml0Lw==, referer: https://checkout.stripe.com/pay/cs_test_a1XKxWOyoUYx3wxGho39BPwn7jU7dp9s7HNCyscXxVR9jEddYSNciqtNeo

		$success_url = preg_replace('/^.*returnurl=([^&]+)&.*$/','\1', $url);
		$cancel_url = preg_replace('/^.*currentUrl=(.+)$/', '\1', $url);
		$button_id =  preg_replace('/^.*&button_id=([^&]+)&.*$/','\1', $url);

		$success_url = base64_decode($success_url);
		$cancel_url =  base64_decode($cancel_url);

		 
		$vars = new stdClass();
		$vars->url = $success_url;
		$vars->cancel_return = $cancel_url;
		$vars->button_id = $button_id;

		$redirectUrl = $this->handleProcessSubmit(
			$input->get('session_id'),
			0,
			$vars,
			false
		);
		// now $this->webhookValidatedPayload is set.
		if (strpos(' n/a error ', $this->paymentStatus)== false) {
			$this->sendMail($vars);
		}
		$application = JFactory::getApplication();
		$application->redirect($redirectUrl);
	}


	private function sendMail($values) { 
		$config = new JConfig();
		$admin = $config->mailfrom;
		$session = JFactory::getSession();


		//plgPaymentStripeHelper::debug('MAIL'.var_export($session->getData()->toArray(), true));
		//plgPaymentStripeHelper::debug('SESS---'.var_export($session->getData()->toArray(), true));
		$sessionVarName = 'stripebutton_vars'.$values->button_id;
		$vars = $session->get($sessionVarName,'');

		/**
		 * now vars contains:
		 *   'adaptiveReceiverList' => NULL,
			 'item_name' => 'Description',
			'buttonId' => 1,
			'submiturl' => 'https://stripe.bevirosso.it/index.php?action=stripebutton_confirm&button_id=1&returnurl=aHR0cHM6Ly9zdHJpcGUuYmV2aXJvc3NvLml0Lw==&currentUrl=aHR0cHM6Ly9zdHJpcGUuYmV2aXJvc3NvLml0Lw==',
			'sourceurl' => 'https://stripe.bevirosso.it/',
			'amount' => 15,
			'currency_code' => 'EUR',
			'user_email' => NULL,
			'default' => '15',
			'placeholder' => 'enteranamount',
			'returnUrl' => 'https://stripe.bevirosso.it/',
			'button' => 
			(object) array(
				'buyText' => 'Pay 15.00\xe2\x82\xac (Basic Stripe)',
				'paymentItemDescription' => 'Description',
				'paymentTitle' => 'Order on test',
				'extraNotice' => '',
			),

		*/
		$stripePObj = $this->webhookValidatedPayload->data->object;

		$sender = sprintf(JText::_("STRIPE_MAIL_SENDER"),$config->sitename);
		$ip = $_SERVER['REMOTE_ADDR'];

		$mailSubject = sprintf(JText::_("STRIPE_MAIL_SUBJECT"), $config->sitename);

		$purchasedItem = $vars->button->paymentItemDescription  . ' ' . 	$vars->amount .' '. $vars->currency_code;

		$customerEmail =  $stripePObj->customer_details->email;
		$search = [
			'%STRIPE_CUSTOMER_NAME%', 
			'%STRIPE_CUSTOMER_EMAIL%', 
			'%STRIPE_ITEM_LINE%',
			'%STRIPE_PURCHASE_DATE%',
			'%STRIPE_CUSTOMER_IP%',
			'%STRIPE_PAYMENT_INTENT_CODE%',
			'%STRIPE_PAYMENT_STATUS%',
			'%STRIPE_PAYMENT_MESSAGE%'
		];
		$replace = [
			$stripePObj->customer_details->name,
			$customerEmail,
			$purchasedItem,
			JFactory::getDate()->toISO8601(false),
			$ip,
			$this->paymentIntent,
			$this->paymentStatus,
			$this->paymentMessage
		];

		$mailBody = str_replace($search, $replace, JText::_("STRIPE_MAIL_LINES"));

		// user mail:
		$mailer = JFactory::getMailer();
		$mailer->setSender(array($config->mailfrom, $sender));
		$mailer->addRecipient($customerEmail);
		$mailer->setSubject($mailSubject);
			
			
		$mailer->isHtml(true);
		$mailer->setBody($mailBody);
		$result =	$mailer->Send();

		// administrator mail
		$mailBody .= '<h3>Information reserved for the site owner</h3>';
		$mailBody .= '<p>Customer email: ' . $customerEmail . '</p>';
		$mailBody .= '<p>Stripe Payment Intent: ' . $this->webhookValidatedPayload->data->object->payment_intent . '</p>';

		$mailer = JFactory::getMailer();
		$mailer->setSender(array($config->mailfrom, $sender));
		$mailer->addRecipient($config->mailfrom);
	
		$mailer->setSubject($mailSubject);
		
		
		$mailer->isHtml(true);
		$mailer->setBody($mailBody);
		$result =	$mailer->Send();
		return $result;
	}

	/**
	 * Make the payment. This is a callback from the popup where the user filled in their
	 * credit card information.
	 * It will store information in the session and redirect $vars->url
	 * which will in turn invoke the onTP_Processpayment() event.
	 * @param array $data
	 * @param stdClass $vars
	 * @return void|boolean
	 */
	function onTP_ProcessSubmit($dataParm, $vars)
	{
		plgPaymentStripeHelper::info('onTP_ProcessSubmit==============================================================');

		// plgPaymentStripeHelper::debug("\n\n  data==========\n  ".var_export($dataParm,true).
  	// 	 			"\n\n  vars==============\n  ".var_export($vars,true));

 	  $this->initStripeLibrary(@$vars->owner, null, $vars->adaptiveReceiverList);

		return $this->handleProcessSubmit(
			$dataParm['stripe_session_id'],
			$dataParm['order_id'],
			$vars,
			true
		);
	}

	function handleProcessSubmit($stripe_session_id, $orderId, $vars, $performRedirect = true) {
		$success_url = $vars->url;
		$cancel_url =$vars->cancel_return;
		
		$tmpFile = $this->getTempFolder(). $stripe_session_id;
		$application = JFactory::getApplication();
		if (file_exists($tmpFile)) {
			plgPaymentStripeHelper::info("  onTP_ProcessSubmit file retrieved $tmpFile");
			$dataString = file_get_contents($tmpFile);
			
		} else {
			$error = JText::_("STRIPE_ERR_PAYMENT_NOTFOUND");
			JError::raiseWarning(500,JText::_("STRIPE_ERR_PAYMENT")." " . $error);
			plgPaymentStripeHelper::error('Stripe Payement error '.$error);
			if ($performRedirect) {
				$application->redirect($cancel_url);
				return false;
			} else {
				return $cancel_url;
			}
		}

		$data = json_decode($dataString);
		$this->paymentStatus = 'n/a'; 
		$this->paymentIntent = '';
		$this->paymentMessage = 'n/a';

		$error = $data->type !== 'checkout.session.completed';
		
		if (! $error ) {
		
			$this->webhookValidatedPayload = $data;
		
			// Stripe Payment success!
			// plgPaymentStripeHelper::debug("Stripe Payment SUCCESS:".var_export($data,true));
			$submitValues = (array)$vars;
			$submitValues['charge']=$dataString;//->__toArray(); // $charge->_values is protected!

			// for onsite plugin set the post data into session and redirect to the notify URL
			$session = JFactory::getSession();
			$session->set('payment_submitpost',$submitValues);

			$this->paymentMessage = JText::_("STRIPE_PAYMENT_FAILED");
			// try to determine payment and update the success string:
			$this->paymentStatus = 'n/a'; // do not change this it is checked 
																		// against to determine whether to send mail for Stripe Button
			if (!empty($data->data->object->payment_status)) {
				$this->paymentStatus = strtolower( $data->data->object->payment_status);
				$this->paymentIntent = $data->data->object->payment_intent;
			
				switch ($this->paymentStatus) {
					case 'unpaid': 
						$this->paymentMessage = JText::_("STRIPE_PAYMENT_SUCCESS_UNPAID");
						$application->enqueueMessage($this->paymentMessage, 'warning');
					break;
					case 'paid':
						$this->paymentMessage = JText::_("STRIPE_PAYMENT_SUCCESS_PAID");
						$application->enqueueMessage($this->paymentMessage);
					break;
					default:
						$application->enqueueMessage($this->paymentMessage);
					break;
				}
			} else {
				$application->enqueueMessage($this->paymentMessage);
			}
		
			if (plgPaymentStripeHelper::$minLogLevel > 0) {
				@\unlink($tmpFile);
			}

			if ($performRedirect) {
				$application->redirect($success_url);
				return true;
			} else {
				return $success_url;
			}

		}
		else {
			JError::raiseWarning(500,JText::_("STRIPE_ERR_PAYMENT")." $error");
			$this->paymentMessage = JText::_("STRIPE_ERR_PAYMENT")." $error";
			$this->paymentStatus = 'error';
			plgPaymentStripeHelper::error('Stripe Payment error '.$error . "\n\nData--:\n".var_export($data,true));
			if ($performRedirect) {
				$application->redirect($cancel_url);
				return false;
			} else {
				return $cancel_url;
			}
			
		}
		if ($performRedirect) {
			return false;
		} else {
			return $cancel_url;
		}
	}

	/**
	 * Return the payment information to the component for further processing
	 * i.e. setting the order as confirmed.
	 * @param unknown $data
	 * @return multitype:NULL string number unknown Ambigous <NULL, string>
	 */
	function onTP_Processpayment($data, $vars=array())
	{
		plgPaymentStripeHelper::info('onTP_Processpayment');
		$error = '';
		plgPaymentStripeHelper::debug("data=======\n\n\n".json_encode($data,  JSON_PRETTY_PRINT)."\n\n\n==================\n\n");
		$submittedData = '';
		if (!isset($data['charge'])) { //matukio!
			$session = JFactory::getSession();
			$submittedData = $session->get('payment_submitpost','');
			plgPaymentStripeHelper::debug("onTP_Processpayment\n\n\nsubmittedData matukio=======\n\n\n".var_export($submittedData,true)."\n==================\n\n");

			/**
			 * The following block could handle the matukio hacks, making the hack to confirmpayment useless.
			 * but it's best to ask Yves - to fix it.
			 */
// 			if (empty($submittedData)) {
// 				$post	= JRequest::get('post');
// 				//$vars = array('somevalue'=>'abc'); fasterjoomla
// 				$session = JFactory::getSession();
// 				$vars = $session->get('payment_submitpost');
// 				// we're handling matukio's non-standard implementation here.
// 				// in case processSubmit wasn't invoked already, we would have no session
// 				// available, and we would ismply invoke it.
// 				$this->onTP_ProcessSubmit($post, $vars);
// 				return;
// 			}
			$data = $submittedData;
		}
		try {
			$error = NULL;
			$charge = json_decode($data['charge']);
			


			plgPaymentStripeHelper::debug('CHARGE========'."\n\n".json_encode($charge, JSON_PRETTY_PRINT)."\n\n======");

			if (isset($charge->data->object->payment_status)) {
				// sca or newer
				switch ($charge->data->object->payment_status) {
					case 'paid': 
						$payment_status = 'C';
						break;
					case 'unpaid':
						$payment_status = 'P'; // Pending
						break;
					default: 
						plgPaymentStripeHelper::error('Unexpected payment status: '.$charge->data->object->payment_status);
						$payment_status = 'P'; // Pending
						break;
				}
			} else  if (isset($charge->paid)) { 
				// legacy?
				
				$payment_status = ($charge->paid==true)?'C':'P';

			
				if ($charge->failure_code != NULL) {
					$error = sprintf( '%s; code: %s',
										$charge->failure_message,
										$charge->failure_code
										);
					$payment_status = 'E';
				}		
			} else {
				// what garbage did we receive?
				plgPaymentStripeHelper::error('Stripe - ERROR unexpected payment structure');
			}
			plgPaymentStripeHelper::info('Payment Status successfully processed: '. $payment_status.';'.$error);

			$input = JFactory::getApplication();
			$option = $input->get('option');
			if ($option!=='com_matukio') {
				$order_id = $data['order_id'];
			} else {
				$order_id = $data['custom']; // $vars->order_id is empty
			}
			
			$amount = $charge->data->object->amount_total;
			if (!empty($charge->data->object->display_items)) {
				$amount = 0;
				foreach($charge->data->object->display_items as $item) {
					$amount += $item->amount;
				}
			}

		} catch (Exception $e) {
			plgPaymentStripeHelper::error('Could not decode charge data '.$e);
			$payment_status = 'E';
		}		

		$result = array(
						'id'=>$data['order_id'],
						'order_id' => $order_id, // this is in the adaptive payment plugin, but it's empty in jTicketing.
						'transaction_id'=>@$charge->data->object->payment_intent,
						'action_type'=>@$charge->object,
						'status'=>$payment_status,
						'txn_type'=>'stripepayment',
						'total_paid_amt'=>$amount/100,
						'raw_data'=> @$charge->data->object, // includes the credit card last digits, cvc pass / fail etc.
						//'rawraw_data'=>$data,
						'error'=>$error,
						'submittedData'=>$submittedData
						);

						// plgPaymentStripeHelper::debug("\n===RESULT===\n".var_export($result,true)."\n======\n");
						plgPaymentStripeHelper::debug("\n===RESULT===\n".json_encode($result,JSON_PRETTY_PRINT)."\n======\n");

		return $result;
	}

	/**
	 * Log to /logs/com_quick2cart_stripe.log
	 * @param unknown $data
	 */
	function onTP_Storelog($data)
	{

		if ($this->params->get('log_write', '0') == '1')
		{
			$log = plgPaymentStripeHelper::Storelog($this->_name, $data);
		}
	}

	/**
	 * Plugin configuration option dashboard data
	 *
	 * @return void
	 */
	public function getToolbarDataJSON() {
		if (!plgPaymentStripeHelper::isAdmin()) {
			return '{}';
		} else {
			$result = new stdClass();
			$result->version = $this->fjStripePluginVersion;
			$result->userConnectOpt = $this->params->get('enableUserToDisableConnect');
			$result->remoteVersion = $this->getRemoteVersion();
			$result->sandbox = $this->params->get('sandbox')?true:false;
			$result->webhook_sandbox = $this->params->get('webhook_secret_sandbox')?true:false;
			$result->webhook_live = $this->params->get('webhook_secret_live')?true:false;
			$result->connect = $this->params->get('enableconnect')?true:false;
			$result->webhook_connect_sandbox = $this->params->get('webhook_connect_secret_sandbox')?true:false;
			$result->webhook_connect_live = $this->params->get('webhook_connect_secret_live')?true:false;
			
			$tempFolder = $this->params->get('tempfolder');
			$aFolder = plgPaymentStripeHelper::getFolderInfo($tempFolder);
			$result->can_write_in_tmp = $aFolder->canWrite;

			return json_encode($result);
		}
	}
	
	/**
	 * curl query to our server to determine the current version published
	 *
	 * @return void
	 */
	function getRemoteVersion() {
		$url = "https://www.fasterjoomla.com/index.php?option=com_ars&view=update&task=stream&format=xml&id=10&dummy=stripepayment.xml";
		$ch = curl_init();    // initialize curl handle
		curl_setopt($ch, CURLOPT_URL, $url); // set url to post to
		curl_setopt($ch, CURLOPT_FAILONERROR, 1);
		curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);// allow redirects
		curl_setopt($ch, CURLOPT_RETURNTRANSFER,1); // return into a variable
		curl_setopt($ch, CURLOPT_TIMEOUT, 4); // times out after 4s
		curl_setopt($ch, CURLOPT_POST, 1); // set POST method
		$result = curl_exec($ch); // run the whole process
		curl_close($ch); 
		$matches = array();
		$version = preg_match('/<version>([0-9\.]+)<\/version>/', $result, $matches) ;
		if (count($matches)>1) {
			return $matches[1];
		} else return 'n/a';
	}	
}