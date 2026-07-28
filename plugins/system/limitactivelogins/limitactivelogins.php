<?php
/* ======================================================
 # Limit Active Logins for Joomla! - v1.0.3 (free version)
 # -------------------------------------------------------
 # For Joomla! CMS (v3.x)
 # Author: Web357 (Yiannis Christodoulou)
 # Copyright (©) 2014-2021 Web357. All rights reserved.
 # License: GNU/GPLv3, http://www.gnu.org/licenses/gpl-3.0.html
 # Website: https:/www.web357.com
 # Demo: https://limitactivelogins.web357.com/
 # Support: support@web357.com
 # Last modified: Wednesday 02 June 2021, 11:32:54 AM
 ========================================================= */

defined('_JEXEC') or die;

# ini_set('display_errors', 1);
# ini_set('display_startup_errors', 1);
# error_reporting(E_ALL);
# echo $test;

use Joomla\CMS\Factory;
jimport('joomla.plugin.plugin');

class plgSystemLimitActiveLogins extends JPlugin
{
	public function onAfterInitialise()
	{
		jimport('joomla.environment.uri' );
		$host = JURI::root();
		$app = JFactory::getApplication();
		$option = JFactory::getApplication()->input->get('option', '', 'STRING');

		// get vars from user
		$loginasuser_at_limitactiveloginscomponent = JFactory::getApplication()->input->get('lauatlalc', '', 'INT');
		$username = JFactory::getApplication()->input->get('lacusr', '', 'RAW');
		$password = JFactory::getApplication()->input->get('lacpas', '', 'RAW');
		
		// login user
		if ($loginasuser_at_limitactiveloginscomponent && !empty($username) && !empty($password))
		{			
			$db = JFactory::getDBO();

			// get user details from db
			$query = $db->getQuery(true)
				->select('id, name, username, password, params, lastvisitDate')
				->from('#__users')
				->where('username=' . $db->quote($username))
				->where('password=' . $db->quote($password));

			$db->setQuery($query);
			$sql_data = $db->loadObject();

			if ($sql_data)
			{
				// redirect to the login as user plugin url
				if (Factory::getApplication()->isClient('site'))
				{
					// insert session
					$url_redirect = 'index.php?loginasclient=1&lacusr='.$username.'&lacpas='.$password;
					$app->redirect(JRoute::_($url_redirect, false));
				}
				elseif (Factory::getApplication()->isClient('administrator'))
				{
					$url_redirect = 'index.php?option=com_limitactivelogins';
					$app->redirect($url_redirect);
				}
			}
		}
	}	
}