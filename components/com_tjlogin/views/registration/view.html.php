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
use Joomla\CMS\Form\FormHelper;
use Joomla\CMS\MVC\View\HtmlView;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Component\ComponentHelper;

/**
 * Registration view class for Tjlogin.
 *
 * @since  1.6
 */
class TjloginViewRegistration extends HtmlView
{
	protected $data;

	protected $form;

	protected $params;

	protected $state;

	public $document;

	public $showRegistrationFields;

	protected $pageclass_sfx;

	protected $isPhoneNumber;

	protected $isEmail;

	protected $phoneRegx;

	protected $countryDialcode;

	protected $isEditCountrycode;

	protected $dialCodeList;

	/**
	 * Method to display the view.
	 *
	 * @param   string  $tpl  The template file to include
	 *
	 * @return  boolean|string
	 *
	 * @since   1.6
	 */
	public function display($tpl = null)
	{
		// Get the view data.
		$this->form   = $this->get('Form');
		$this->data   = $this->get('Data');
		$this->state  = $this->get('State');

		/** @scrutinizer ignore-call */
		$this->params = $this->state->get('params');

		require_once JPATH_SITE . '/components/com_tjlogin/helpers/configs.php';
		$helpersConfigs = new TjloginHelpersConfigs;
		$this->showRegistrationFields = $helpersConfigs->getRegistrationFields();
		$this->isPhoneNumber = $this->showRegistrationFields['phonenumber'];
		$this->isEmail = $this->showRegistrationFields['email'];

		$params = ComponentHelper::getParams('com_tjlogin');
		$this->phoneRegx = $params->get('validation_regex', '^([0|\+[0-9]{1,5})?([7-9][0-9]{9})$');
		$this->countryDialcode = $params->get('default_country_dialcode');
		$this->isEditCountrycode = $params->get('register_edit_countrycode');
		$loginPassword = (int) $params->get('login_using_password');
		$loginOtp = (int) $params->get('login_using_otp');

		$app   = Factory::getApplication();

		if ($this->isPhoneNumber == 1 && $loginOtp === 0 && $loginPassword === 0)
		{
			$app->enqueueMessage(Text::_('COM_TJLOGIN_REGISTRATION_ATLEST_ONE_ENABLE_OPTION_PASS_OTP'), 'error');
		}

		FormHelper::addFieldPath(JPATH_COMPONENT_ADMINISTRATOR . '/models/fields');
		$countryCode = FormHelper::loadFieldType('countriesdialcode', false);
		$this->dialCodeList = $countryCode->getOptionsExternally();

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

		// Escape strings for HTML output
		$this->pageclass_sfx = htmlspecialchars($this->params->get('pageclass_sfx'), ENT_COMPAT, 'UTF-8');

		$this->prepareDocument();

		return parent::display($tpl);
	}

	/**
	 * Prepares the document.
	 *
	 * @return  void
	 *
	 * @since   1.6
	 */
	protected function prepareDocument()
	{
		$app   = Factory::getApplication();
		$menus = $app->getMenu();

		// Because the application sets a default page title,
		// we need to get it from the menu item itself
		$menu = $menus->getActive();

		if ($menu)
		{
			$this->params->def('page_heading', $this->params->get('page_title', $menu->title));
		}
		else
		{
			$this->params->def('page_heading', Text::_('COM_USERS_REGISTRATION'));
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
}
