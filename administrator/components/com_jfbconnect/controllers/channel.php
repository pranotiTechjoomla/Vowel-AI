<?php
/**
 * @package         JFBConnect
 * @copyright (c)   2009-2023 by SourceCoast - All Rights Reserved
 * @license         http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 * @version         Release v9.1.55
 * @build-date      2023/11/27
 */

defined('_JEXEC') or die;

use Joomla\CMS\MVC\Controller\FormController;

jimport('joomla.application.component.controllerform');
class JFBConnectControllerChannel extends FormController
{
    private function checkAutotune()
    {
        // Saving an object or action
        $appConfig = JFBCFactory::config()->get('autotune_app_config', array());
        $namespace = $appConfig['namespace'];
        if ($namespace == '')
            return false;
        else
            return true;
    }
}