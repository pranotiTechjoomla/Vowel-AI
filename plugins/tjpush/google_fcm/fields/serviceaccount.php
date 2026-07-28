<?php
/**
 * @package     JMailAlerts
 * @subpackage  com_jmailalerts
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2019 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access.
defined('_JEXEC') or die();

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;

HTMLHelper::_('behavior.formvalidator');

/**
 * Custom cron field for component params.
 *
 * @since  2.5.0
 */
class JFormFieldServiceAccount extends JFormField
{
	/**
	 * Method to get the field input markup.
	 *
	 * @return	string	The field input markup.
	 *
	 * @since	1.6
	 */
	public function getInput()
	{
		jimport('joomla.filesystem.file');

		$file = JPATH_SITE . '/plugins/tjpush/google_fcm/service_account_key/service-account.json';

		if (!JFile::exists($file))
		{
			Factory::getApplication()->enqueueMessage(
				Text::_('PLG_TJPUSH_GOOGLE_SERVICE_ACCOUNT_JSON_DOES_NOT_EXIST'),
				'warning'
			);
		}

		if (!JFile::write($file, trim($this->value)))
		{
			Factory::getApplication()->enqueueMessage(
				Text::_('PLG_TJPUSH_GOOGLE_SERVICE_ACCOUNT_JSON_FILE_WRITE_ERROR'),
				'warning'
			);
		}

		$document = JFactory::getDocument();
		$script   = '
			jQuery(document).ready(function() {
				document.formvalidator.setHandler("json", function(value) {
					try {
						var params = JSON.stringify(JSON.parse(value));
						return true;
					}
					catch(e) {
						return false;
					}
				});
			});';
		$document->addScriptDeclaration($script);

		return '<textarea
			name="' . $this->name . '"
			id="' . $this->id . '"
			rows="' . $this->getAttribute('rows') . '"
			columns="' . $this->getAttribute('columns') . '"
			class="' . $this->class . '"
			>' . trim($this->value) . '</textarea>';
	}

	/**
	 * Get Cron Key
	 *
	 * @param   string  $name          Name
	 * @param   string  $value         Value
	 * @param   object  &$node         JForm field
	 * @param   string  $control_name  Name
	 *
	 * @return  string
	 */
	public function getCronKey($name, $value, &$node, $control_name)
	{
		// Generate randome string
		if (empty($value))
		{
			$length       = 10;
			$characters   = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
			$randomString = '';

			for ($i = 0; $i < $length; $i++)
			{
				$randomString .= $characters[rand(0, strlen($characters) - 1)];
			}

			return "<input type='text' name='" . $name . "' value='" . $randomString . "'>";
		}

		return "<input type='text' name='$name' value=" . $value . "></label>";
	}

	/**
	 * Get Cron URL
	 *
	 * @param   string  $name          Name
	 * @param   string  $value         Value
	 * @param   object  &$node         JForm field
	 * @param   string  $control_name  Name
	 *
	 * @return  string
	 */
	public function getCronUrl($name, $value, &$node, $control_name)
	{
		$params                    = JComponentHelper::getParams('com_jmailalerts');
		$this->private_key_cronjob = $params->get('private_key_cronjob');

		$url = JRoute::_(
				JUri::root() .
				'index.php?option=com_jmailalerts&view=emails&tmpl=component&task=processMailAlerts&pkey=' .
				$this->private_key_cronjob
		);

		return $url;
	}
}
