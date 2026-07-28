<?php
/**
 * @package     JMailAlerts
 * @subpackage  com_jmailalerts
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2022 Techjoomla. All rights reserved.
 * @license     http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */

// Do not allow direct access
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\FormController;

/**
 * Mail simulate controller class.
 *
 * @package     JMailAlerts
 * @subpackage  com_jmailalerts
 * @since       2.6.1
 */
class JmailalertsControllerMailsimulate extends FormController
{
	/**
	 * Calls the model method to return email address
	 *
	 * @return  void
	 */
	public function simulate()
	{
		// Check for request forgeries
		// Session::checkToken() or jexit(Text::_('JINVALID_TOKEN'));

		$input = Factory::getApplication()->input;
		$model = $this->getModel();

		$targetUserId = $input->get('user_id_box', '', 'INT');

		if ($targetUserId == '')
		{
			$msg = Text::_('COM_JMAILALERTS_ENTR_ID');
			$this->setRedirect('index.php?option=com_jmailalerts&view=mailsimulate', $msg);
		}
		else
		{
			$val = $model->simulate();

			if ($val == 1)
			{
				$msg = Text::_('COM_JMAILALERTS_MAIL_SENT');
				$this->setRedirect('index.php?option=com_jmailalerts&view=mailsimulate', $msg);
			}
			elseif ($val == 2)
			{
				$msg = Text::_('COM_JMAILALERTS_NO_USER');
				$this->setRedirect('index.php?option=com_jmailalerts&view=mailsimulate', $msg);
			}
			elseif ($val == 3)
			{
				$msg = Text::_('COM_JMAILALERTS_NO_MAIL_SENT');
				$this->setRedirect('index.php?option=com_jmailalerts&view=mailsimulate', $msg);
			}
			else
			{
				$msg = Text::_('COM_JMAILALERTS_ERROR_SENDING_EMAIL');
				$this->setRedirect('index.php?option=com_jmailalerts&view=mailsimulate', $msg, 'error');
			}
		}
	}
}
