<?php
/**
 *  Stripe Payment Plugin
 *
 *  @copyright  Copyright (c) 2009-2013 FasterJoomla. All rights reserved.
 *
 *  @license    GNU General Public License version 2, or later
 *
 *  Homepage: https://www.fasterjoomla.com/extensions/stripe-joomla-payment-plugin
 *  Download: https://www.fasterjoomla.com/download/stripe/stripe-payment
 *
 *  This is a commercial product! No free downloads/updates
 */

defined( '_JEXEC' ) or die( 'Restricted access' );
die();
?>
Version 3.7.0 2021/06/16
  Modified the field type for the configuration option: Exclude pages (in Security)
	now you don't need to insert the individual ids manually.
	The previous configuration should be automatically migrated.

	Fixed installation hooks to automatically enable all plugins.

Version 3.6.5 2021/06/15
	Added toolbar to the main page of the plugin's configuration.
	Shows current version and online version,
	Whether the site is in test or live mode,
	If any webhooks are missing, 
	and if Connect is enabled, along with its webhooks missing.

Version 3.6.4 2021/06/12
  Support for multi-currency fees for Vendors in JTicketing, JGive, Quick2Cart

Version 3.6.3 2021/06/11
	Prevented PHP error display in Stripe Button, as it would break the JSON output in some configurations

Version 3.6.2 2021/06/10
	Bumped Stripe library to 7.83.0

Version 3.6.1 2021/06/09
	Removed zip code option; either none (let SCA rules decide) or Address.
	If a TJ product does not provide commision (i.e. jTicketing + TJVendor) retrieve it directlyl from TJVendor
	Stripe Connect now stores vendor data in the #__vendor_client_xref params,
	leaves #__tjvendors_vendors params alone, and updates its modified_time field instead.

Version 3.6.0 2021/06/08
	Stripe Connect and Stripe Webhooks renamed to prevent naming clashes.
	All Connect webhooks need to be recreated.

Version 3.5.5 2021/05/28
  Stripe Connect - JTicketing fixes
	
Version 3.5.4 2021/05/19
  Restored compatibility with JTicketing 3.3+ (where the &processor param was renamed &processor_ )

Version 3.5.3 2021/05/14
	Bugfix: returnUrl on variable button and spaces in description now work as expected.

Version 3.5.2 2021/05/13
	Updated tests on Quick2Cart, JTicketing, JGive, standalong Button.

Version 3.5.1 2021/05/04 - Star Wars Day
	Changed all urls to NON-SEF! Please note: this should handle multisite or sub-domains or sub-folders sites corretly.
	You DO NOT need to recreate the webhooks if they were working previously.

Version 3.5.0 2021/04/11
	Support for new Quick2Cart 3.0 TJ-Vendors edition.
	Init review of Stripe Connect.
	Added a new button to setup Stripe Connect - specific webhooks.

Version 3.4.4 2021/03/03
	Force add the processor attribute to the return url in case it is not provided 
	by the calling component

Version 3.4.3 2021/01/29
	Quick2cart support

Version 3.4.2 2021/01/25
	Stripe Button does NOT send an email on error or fake payments.

Version 3.4.1 2021/01/23
  Stripe Button sends a more complete email. You can edit the mail content using 
	Joomla Language Overrides with STRIPE_MAIL_SENDER, STRIPE_MAIL_SUBJECT, STRIPE_MAIL_LINES

Version 3.4.0 2021/01/17
	Stripe Button now returns the email address of the customer.
	The courtesy mail has now switched to a single translation string: STRIPE_MAIL_LINES 
	
Version 3.3.4 2020/11/26
	Refactored the plugin configuration
	Added iDEAL, p24, giropay, EPS, Bancontact, FPX, and Alipay

Version 3.3.3 
	Sofort support finalised for JGive and JTicketing
	Triggers invoked on JGive

Version 3.3.2
	Improved layout of the return page, and added new strings and warning color for pending payments.
	The strings are STRIPE_PAYMENT_SUCCESS_PAID and STRIPE_PAYMENT_SUCCESS_UNPAID
	  for delayed payment gateways such as Sofort.
	Added the async webhooks. Users need to recreate the webhooks on the plugin configuration
	When a late confirmation (from a delayed payment processor) or a refund is requested, the 
	order status is automatically updated in the db if the products JGive or JTicketing are installed.

Version 3.3.1
  Sofort and Card working on JGive and JTicketing, single webhook

Version 3.3.0
  Added support for Sofort - alpha no extra webhooks

Version 3.2.1
	When installing Stripe Button without the Stripe Plugin, prevent blocking errors.
	When you install Stripe Button and have Stripe Payment disabled, or not installed at all, all pages in the administrator will show a warning.
	In order to prevent the warning from showing, you can also disable the Stripe Button.

Version 3.2.0 2020/11/20
  Bumped stripe library to 7.65.0
	Fixed an issue retrieving the callback info from Stripe

Version 3.1.2 2020/07/14
	Fixed a bug where multiple buttons on a page would send the wrong amount in the email

Version 3.1.1 2020/06/03
	Bumped stripe version

Version 3.0.9 2020/03/23
	Added support for one param in the TPProcessPayment call.

Version 3.0.8
	Added the returnUrl to the button parameters: you will be redirected to the chosen page
	Bump Stripe php library version to 7.27.1

Version 3.0.7
	Powerful temp folder editor in the plugin settings.
	Please open and save before you continue using it.
	
Version 3.0.6
	BUGFIX on some webserver configuration the session id was always lost 
				 and the payment didn't complete (only with jTicketing).
	Bump Stripe php library version to 7.14.2
	
Version 3.0.5 
  Bump Stripe php library version to 7.10
	Fixed error with random functions being redefined on button payment	

Version 3.0.4 2019/09/14
	Webhooks: Added full functionality to view, delete, and create webhooks. The secret is
		copied in the appropriate configuration box and the user prompted to save.

	The webhooks payloads are now verified for integrity before processing.


Version 3.0.3 2019/09/13
	Stripe Checkout
	1. Webhooks are mandatory. The Stripe plugin configuration has a new button 
	   in the Connect options to create a webhook; only click it once.

	Webhooks sessions are persisted in the temporary folder under the subfolder stripe.

	2. The plugin stripe_button, now mandatory, receives the webhook data from Stripe, and makes
		it available to the Techjoomla plugin POSTING to it.

	3. session->payment_submitpost used to contain the "Stripe::Charge" details; now it contains the 
		data->object of the webhook payload.

Version 3.0.2 2019/09/04
	The new SCA implementation required several changes; here's a list of those that affect your security:
	1. The Stripe Button plugin is now required.
	
	The new javascript library should be included on all pages for maximum protection.
	The Stripe v3 script (now mandatory) handles this; you can optionally limit the pages or components you want
	to be excluded from loading the Stripe javascript library from the main Stripe plugin configuration.


Version 3.0.1 2019/08/20
	https://stripe.com/docs/connect/updated-requirements/accounts-arguments
	Update api version to 2019-08-14
	

Version 3.0.0 2019/08/08
	Migrate away from the Charges api to Payment Intents to support SCA (Strong Client Auth)
	Update Stripe library to 6.

------------------------

Version 2.3.2 2019/01/25
  Added default and placeholder text to variable amount button

Version 2.3.1 2019/01/08
	Joomla 4! compatibility (partial)
	Moving from JDispatcher to JEventDispatcher

Version 2.2.4 2019/01/08
	Bumped Stripe Library to 6.28
	Added the Joomla! installer to Stripe and Stripe Connect, so now all Stripe plugins have automated updates; 

Version 2.2.3 2019/01/07
	New editors plugin, adds a button to the admin editor to quickly insert shortcodes
	All plugins auto-enable on first install.

	Breaking change: The text "Pay Now" by default changed to "Pay 10,50€".
	To revert to its previous behaviour, use the Language Override feature in 
	Joomla to set the strings as follows:
	; Production setting, with amount:
	STRIPE_PAY_NOW="Pay %AMOUNT%"
	; Production setting, simple text (as it was):
	STRIPE_PAY_NOW="Pay Now"

	; Test setting:
	STRIPE_PAY_NOW_BASIC="Pay %AMOUNT% (Basic Stripe)"
	STRIPE_PAY_NOW_CONNECT="Pay %AMOUNT% (Stripe Connect)"
	; Same principle applies.


Version 2.1.2 2019/01/06 DEBUG
	Stripe button supports variable amount payment.

Version 2.1.1 2019/01/05 DEBUG
	New plugin to allow replacement of the Stripe Button tag, i.e.
	{stripe-button amount="12.25" currency="EUR" description="buy you a beer"}

Version 2.0.16 2018/12/12 DEBUG
	Modified the Joomla adminform Submit so the Stripe plugin now redirects to itself once selected,
		and only if the configuration is incomplete.

Version 2.0.8 2018/11/30
  Added debug level option in the plugin configuration, to choose the verbosity of the error log.

Version 2.0.7 2018/10/31
	JGive support for Connect added.

Version 2.0.6 2018/10/24
	JTicketing improved the api implementation, now the plugin runs much faster.
	Disabling the Stripe Connect plugin now has no effect on the connect functionality.

Version 2.0.5 2018/10/23
	JGive 2.2.0 tested, no connect yet.

Version 2.0.4 2018/10/23
	Polished interface and code
	Added frontend support
	Added fraud prevention options
	
Version 2.0.1  2018/10/18
	Simplified internal structure and param names

Version 2.0.0  2018/10/15
	Updated libraries to 6-19-5
	All new compatibility with StripeConnect
	Improved error management
	Compatibility with TJ-Vendor - based multi-vendor and multi-component sites.

--------------------------

Version 1.3.19  2018/09/11
    Restored full features on stripe connect.

Version 1.3.18  2018/09/09
    Updated libraries to 6-17

Version 1.3.17  2018/06/06
    Updated libraries to 6-4

Version 1.3.15  2018/03/06
    Now compatibile with TJ-Ticketing 2.0.18
    The TLS1.2 option needs to be disabled as this is now deprecated by Stripe.

Version 1.3.11  2017/01/16
	Added the configuration option to force request the tls1.2 apibase,
	as it was breaking the functionality on one server. This option is now
	off by default.

Version 1.3.10  2017/01/13
	Updated Stripe Library to 4.3.0
	Addressed the TLS 1.0-1.2 error
		https://support.stripe.com/questions/how-do-i-upgrade-my-stripe-integration-from-tls-1-0-to-tls-1-2#php

	Previous Libraries are no longer available.

Version 1.3.9   2016/11/03
	Updated Stripe Library to 4.1
	Previous libraries 3.4 and 3.6 still available for smooth migration.

Version 1.3.8	2016/01/13
	Updated Stripe Library to 3.6
	Removed 1.x library

	If you have selected a 1.x library in the configuration, the Stripe plugin
	will now default to version 3.6. For easy migration, 3.4 is still available.

Versione 1.3
	Introduced
