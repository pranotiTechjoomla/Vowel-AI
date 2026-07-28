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

class plgInstallerLimitactivelogins extends JPlugin
{
    // Web357 Framework Helper Class
	public static function W357FrameworkHelperClass()
	{
		// Call the Web357 Framework Helper Class
		require_once(JPATH_PLUGINS.DIRECTORY_SEPARATOR.'system'.DIRECTORY_SEPARATOR.'web357framework'.DIRECTORY_SEPARATOR.'web357framework.class.php');
		$w357frmwrk = new Web357FrameworkHelperClass;
		return $w357frmwrk;
	}
    
    public function onInstallerBeforePackageDownload(&$url, &$headers)
    {
        if (parse_url($url, PHP_URL_HOST) == 'downloads.web357.com') {

            if ($apikey = $this->W357FrameworkHelperClass()->apikey) {

                $current_url = JURI::getInstance()->toString();
                $parse = parse_url($current_url);
                $domain = isset($parse['host']) ? $parse['host'] : 'domain.com';
        		$uri = JUri::getInstance($url);
                $uri->setVar('liveupdate', 'true');
                $uri->setVar('domain', $domain);
                $uri->setVar('dlid', $apikey);
                $url = $uri->toString();

            } else {

                // load default and current language
                $jlang = JFactory::getLanguage();
                $jlang->load('plg_system_web357framework', JPATH_ADMINISTRATOR, 'en-GB', true);

                // warn about missing api key
                JFactory::getApplication()->enqueueMessage(JText::_('W357FRM_APIKEY_WARNING'), 'notice');
            }

        }

        return true;
    }

}