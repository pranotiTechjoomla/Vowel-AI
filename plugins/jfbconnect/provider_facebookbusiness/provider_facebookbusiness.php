<?php
/**
 * @package         JFBConnect
 * @copyright (c)   2009-2023 by SourceCoast - All Rights Reserved
 * @license         http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 * @version         Release v9.1.55
 * @build-date      2023/11/27
 */

defined('_JEXEC') or die;

jimport('sourcecoast.plugins.providerPlugin');

class plgJFBConnectProvider_Facebookbusiness extends JFBConnectProviderPlugin
{
    public function __construct(&$subject, $params)
    {
        $this->provider = 'facebookbusiness';
        parent::__construct($subject, $params);
    }
}