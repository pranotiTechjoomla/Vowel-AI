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

jimport('sourcecoast.plugins.jfbconnectPlugin');

class JFBConnectProviderPlugin extends JFBConnectPlugin
{
    var $provider;

    public function __construct(&$subject, $params)
    {
        if(JVERSION >= 4.0)
        {
            $dispatcher = Factory::getApplication()->getDispatcher();
            $dispatcher->addListener('onGetSocialLoginProviders', [$this, 'onGetSocialLoginProviders']);
        }
        parent::__construct($subject, $params);
    }

    public function onGetSocialLoginProviders()
    {
        return $this->provider;
    }
}