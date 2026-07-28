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

use Joomla\CMS\Language\Text;
use Joomla\CMS\Toolbar\ToolbarHelper;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

class SCAdminHelper
{
    static function addAutotuneToolbarItem()
    {
        ToolBarHelper::divider();

        JFBConnectUtilities::loadLanguage('com_jfbconnect');
        $autotuneModel = BaseDatabaseModel::getInstance('AutoTune', 'JFBConnectModel');
        $upToDate = $autotuneModel->isUpToDate();
        $icon = 'options';

        if ($upToDate)
            ToolBarHelper::custom('autotune', $icon, $icon, Text::_('COM_JFBCONNECT_BUTTON_AUTOTUNE'), false);
        else
            ToolBarHelper::custom('autotune', $icon, $icon, Text::_('COM_JFBCONNECT_BUTTON_AUTOTUNE_RECOMMENDED'), false);
    }

    static function getAutotuneControlIconText()
    {
        JFBConnectUtilities::loadLanguage('com_jfbconnect');
        $autotuneModel = BaseDatabaseModel::getInstance('AutoTune', 'JFBConnectModel');
        $upToDate = $autotuneModel->isUpToDate();

        if ($upToDate)
            return Text::_('COM_JFBCONNECT_BUTTON_AUTOTUNE');
        else
            return '<span class="warning">'.Text::_('COM_JFBCONNECT_BUTTON_AUTOTUNE_RECOMMENDED').'</span>';
    }
}