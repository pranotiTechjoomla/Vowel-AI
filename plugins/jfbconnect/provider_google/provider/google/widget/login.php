<?php
/**
 * @package         JFBConnect
 * @copyright (c)   2009-2023 by SourceCoast - All Rights Reserved
 * @license         http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 * @version         Release v9.1.55
 * @build-date      2023/11/27
 */

// Check to ensure this file is included in Joomla!
defined('_JEXEC') or die;

class JFBConnectProviderGoogleWidgetLogin extends JFBConnectProviderWidgetLogin
{
    function __construct($provider, $fields)
    {
        parent::__construct($provider, $fields, 'scGoogleLoginTag');

        $this->examples = array (
            '{SCGoogleLogin}',
            '{SCGoogleLogin text=Login With Google logout=true logout_url=http://www.sourcecoast.com}'
        );

        $this->className = 'scGoogleLoginTag';
        $this->tagName = 'SCGoogleLogin';
    }
}
