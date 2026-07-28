<?php
/**
 * @package         JFBConnect
 * @copyright (c)   2009-2023 by SourceCoast - All Rights Reserved
 * @license         http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 * @version         Release v9.1.55
 * @build-date      2023/11/27
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\MVC\Controller\AdminController;

jimport('joomla.application.component.controlleradmin');
class JFBConnectControllerChannels extends AdminController
{
    public function getModel($name = 'Channel', $prefix = 'JFBConnectModel', $config = array('ignore_request' => true))
    {
        $model = parent::getModel($name, $prefix, $config);

        return $model;
    }

    public function deletePost()
    {
        $app = Factory::getApplication();
        $pks = $app->input->get('cid', 0, '', 'array');
        $apModel = BaseDatabaseModel::getInstance('Autopost', 'JFBConnectModel');

        // Iterate the items to delete each one.
        foreach ($pks as $i => $pk)
        {
            $apModel->deleteActivity($pk);
        }

        $this->setRedirect('index.php?option=com_jfbconnect&view=channelhistory');
    }
}