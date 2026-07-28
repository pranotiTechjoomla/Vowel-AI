<?php
/**
 * @package     Joomla.Site
 * @subpackage  com_users
 *
 * @copyright   Copyright (C) 2005 - 2020 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

/**
 * @version    CVS: 1.0.0
 * @package    Com_Tjlogin
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */

defined('_JEXEC') or die;
use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Factory;
use Joomla\CMS\Helper\AuthenticationHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Form\FormHelper;
use Joomla\CMS\Component\ComponentHelper;
/**
 * Login view class for Tjlogin.
 *
 * @since  1.5
 */
class TjloginViewLogin extends HtmlView
{
	protected $form;

	protected $params;

	protected $state;

	protected $user;

	protected $tjlogin_params;

	protected $defaultCountryCode;

	protected $phoneRegx;

	protected $showRegistrationFields;

	protected $dialCodeList;

	protected $pageclass_sfx;

	protected $otp_resend_time;

	/**
	 * Method to display the view.
	 *
	 * @param   string  $tpl  The name of the template file to parse; automatically searches through the template paths.
	 *
	 * @return  mixed  A string if successful, otherwise an Error object.
	 *
	 * @since   1.5
	 */
	public function display($tpl = null)
	{
		// Get the view data.
		$this->user   = Factory::getUser();
		$this->form   = $this->get('Form');
		$this->state  = $this->get('State');
		$this->params = $this->state->get('params');

		// Start TJlogin code

		// @TJ - Get tjlogin component params
		$this->tjlogin_params = ComponentHelper::getParams('com_tjlogin');
		$this->defaultCountryCode = $this->tjlogin_params->get('default_country_dialcode');
		$this->phoneRegx = $this->tjlogin_params->get('validation_regex', '^([0|\+[0-9]{1,5})?([7-9][0-9]{9})$');
		$this->otp_resend_time = $this->tjlogin_params->get('otp_resend_time', '60');

		// @TJ - Get field display configs
		require_once JPATH_SITE . '/components/com_tjlogin/helpers/configs.php';
		$helpersConfigs = new TjloginHelpersConfigs;
		$this->showRegistrationFields = $helpersConfigs->getRegistrationFields();

		// @TJ - Get country code list
		FormHelper::addFieldPath(JPATH_COMPONENT_ADMINISTRATOR . '/models/fields');
		$countryCode = FormHelper::loadFieldType('countriesdialcode', false);
		$this->dialCodeList = $countryCode->getOptionsExternally();

		// End TJlogin code

		// Check for errors.
		$errors = $this->get('Errors');
		$errorCount = count($errors);

		if ($errorCount)
		{
			JError::raiseError(500, implode('<br />', $errors));

			return false;
		}

		// Check for layout override
		$active = Factory::getApplication()->getMenu()->getActive();

		if (isset($active->query['layout']))
		{
			$this->setLayout($active->query['layout']);
		}

		$tfa = AuthenticationHelper::getTwoFactorMethods();
		$this->tfa = is_array($tfa) && count($tfa) > 1;

		// Escape strings for HTML output
		$this->pageclass_sfx = htmlspecialchars($this->params->get('pageclass_sfx'), ENT_COMPAT, 'UTF-8');

		$this->prepareDocument();

		parent::display($tpl);
	}

	/**
	 * Prepares the document
	 *
	 * @return  void
	 *
	 * @since   1.6
	 */
	protected function prepareDocument()
	{
		$app   = Factory::getApplication();
		$menus = $app->getMenu();
		$user  = Factory::getUser();
		$login = $user->get('guest') ? true : false;

		// Because the application sets a default page title,
		// we need to get it from the menu item itself
		$menu = $menus->getActive();

		if ($menu)
		{
			$this->params->def('page_heading', $this->params->get('page_title', $menu->title));
		}
		else
		{
			$this->params->def('page_heading', $login ? Text::_('JLOGIN') : Text::_('JLOGOUT'));
		}

		$title = $this->params->get('page_title', '');

		if (empty($title))
		{
			$title = $app->get('sitename');
		}
		elseif ($app->get('sitename_pagetitles', 0) == 1)
		{
			$title = Text::sprintf('JPAGETITLE', $app->get('sitename'), $title);
		}
		elseif ($app->get('sitename_pagetitles', 0) == 2)
		{
			$title = Text::sprintf('JPAGETITLE', $title, $app->get('sitename'));
		}

		$this->document->setTitle($title);

		if ($this->params->get('menu-meta_description'))
		{
			$this->document->setDescription($this->params->get('menu-meta_description'));
		}

		if ($this->params->get('menu-meta_keywords'))
		{
			$this->document->setMetadata('keywords', $this->params->get('menu-meta_keywords'));
		}

		if ($this->params->get('robots'))
		{
			$this->document->setMetadata('robots', $this->params->get('robots'));
		}
	}

	/**
	 * Get after login redirect url
	 *
	 * @return  string
	 *
	 * @since   1.6
	 */
	protected function getRedirectUrl()
	{
		// @TJ - If extra param is passed as redirect=base64_decoded_URL, use this param to redirect to that URL
		$redirectUrl = base64_decode(Factory::getApplication()->input->get('redirect'));
		$redirectUrl = $redirectUrl ? $redirectUrl : $this->params->get('login_redirect_menuitem');
		$return = $this->form->getValue('return', '', $this->params->get('login_redirect_url', $redirectUrl));

		return base64_encode($return);
	}
}
