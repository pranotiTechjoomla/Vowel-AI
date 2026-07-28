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
use Joomla\CMS\MVC\Controller\BaseController;

$input = Factory::getApplication()->input;
$task = $input->getCmd('task', '');
require_once (dirname(__FILE__) . '/controller.php');

if (!$task)
{
    $view = $input->getCmd('view', '');
    // Build up the controller / task dynamically
    if ($view == "loginregister" || $view == 'opengraph' || $view == 'account')
        $input->set('task', $view . '.' . 'display');
}


$controller = BaseController::getInstance('jfbconnect');

$controller->execute($input->get('task'));
$controller->redirect();