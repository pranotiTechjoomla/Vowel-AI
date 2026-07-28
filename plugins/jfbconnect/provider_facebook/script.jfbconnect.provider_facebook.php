<?php
/**
 * @package         JFBConnect
 * @copyright (c)   2009-2023 by SourceCoast - All Rights Reserved
 * @license         http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 * @version         Release v9.1.55
 * @build-date      2023/11/27
 */

// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Registry\Registry;
use Joomla\Filesystem\Folder;

jimport('joomla.filesystem.folder');
jimport('joomla.installer.helper');
jimport('joomla.installer.adapters.plugin');

class Plgjfbconnectprovider_facebookInstallerScript
{
    var $_db;
    var $jfbconnectVersion;
    var $packages = array();

    var $supportedMinimumJoomla = "3.9.0";
    var $supportedJFBConnect = "9.0.0";

    var $installer;

    public function __construct($installer)
    {
        $this->_db = Factory::getDBO();
        $this->installer = $installer;
    }

    public function preflight($type, $parent)
    {
        // Always allow uninstallation
        if ($type == "uninstall")
            return true;

        // Check if Joomla version is correct. Mainly, J2.5 can't be installed on J3.0
        if (version_compare(JVERSION, $this->supportedMinimumJoomla, '<'))
        {
            throw new Exception('JFBConnect requires Joomla '.$this->supportedMinimumJoomla.' or higher. Please upgrade Joomla to the latest stable release to use JFBConnect.');
            return false;
        }

        $jfbcVersion = $this->getJFBConnectVersion();
        if (version_compare($jfbcVersion, $this->supportedJFBConnect, '<')) {
            throw new Exception('JFBConnect provider plugins requires JFBConnect ' . $this->supportedJFBConnect . ' or higher. Please upgrade JFBConnect to the latest stable release to use JFBConnect provider.');
            return false;
        }

        // Remove the Channels directory as we've moved many of them to the FB Business Plugin
        $dir = JPATH_PLUGINS . '/jfbconnect/provider_facebook/provider/facebook/channel';
        if(is_dir($dir))
            Folder::delete($dir);

        return true;
    }

    private function getJFBConnectVersion()
    {
        $db = Factory::getDbo();
        $query = $db->getQuery(true);
        $query->select('manifest_cache')
            ->from($db->qn('#__extensions'))
            ->where("(" . $db->qn('element') . '=' . $db->q('com_jfbconnect') . ' AND ' .
                $db->qn('enabled') . "= 1)"
            );
        $db->setQuery($query);
        $data = $db->loadObject();

        $reg = new Registry($data->manifest_cache);
        return $reg->get('version');
    }
}