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

class JFBConnectProviderGoogleWidgetIdentitylogin extends JFBConnectWidget
{
    var $name = "IdentityLogin";
    var $systemName = "identitylogin";
    var $className = "sc_googleidentity";
    var $tagName = "scgoogleidentity";
    var $examples = array (
        '{SCGoogleIdentityLogin}',
       );
    protected function getTagHtml()
    {
        $url = 'https://joomla.test/index.php?option=com_jfbconnect&task=authenticate.callback&provider=google';
        $tag = '<script src="https://accounts.google.com/gsi/client" async defer></script>'
                .'<div id="g_id_onload"'
                .'data-client_id="'.$this->provider->appId.'"'
                .'data-login_uri="'.$url.'"'
                .'data-auto_prompt="false">'
                .'</div>'
                .'<div class="g_id_signin"'
                .'data-type="standard"'
                .'data-size="large"'
                .'data-theme="outline"'
                .'data-text="sign_in_with"'
                .'data-shape="rectangular"'
                .'data-logo_alignment="left">'
                .'</div>';
        return $tag;
    }
}
