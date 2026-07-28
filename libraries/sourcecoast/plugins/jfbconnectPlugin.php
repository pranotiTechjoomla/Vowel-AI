<?php
/**
 * @package         SourceCoast Extensions
 * @copyright (c)   2009-2023 by SourceCoast - All Rights Reserved
 * @license         http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 * @version         Release v9.1.55
 * @build-date      2023/11/27
 */

// Check to ensure this file is included in Joomla!
defined('_JEXEC') or die;

use Joomla\CMS\Plugin\CMSPlugin;

jimport('joomla.plugin.plugin');
jimport('joomla.filesystem.file');

class JFBConnectPlugin extends CMSPlugin
{
    protected $factoryFile;
    protected $factoryFound;
    public $factoryFileFound;

    function __construct(&$subject, $params)
    {
        $this->factoryFile = JPATH_ROOT . '/components/com_jfbconnect/libraries/factory.php';

        parent::__construct($subject, $params);

        $this->isLoaded();
    }

    protected function isLoaded()
    {
        $this->factoryFileFound = is_file($this->factoryFile);
        $this->factoryFound = class_exists('JFBCFactory');

        return $this->factoryFileFound && $this->factoryFound;
    }
}