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

use Joomla\CMS\Factory;
use Joomla\Registry\Registry;
use Joomla\CMS\Uri\Uri;

class JFBConnectProviderTwitter extends JFBConnectProvider
{
    function __construct()
    {
        $this->name = "Twitter";
        $this->usernamePrefix = "t_";
        $this->loginPrefix = "tw";

        $this->customSettings = [
            'twitter_challenge_key' => 'challenge',
        ];

        parent::__construct();
    }

    function setupAuthentication()
    {
        $challenge = $this->configModel->get('twitter_challenge_key');

        $this->options = new Registry();
        $this->options->set('redirect_uri', Uri::base() . 'index.php?option=com_jfbconnect&task=authenticate.callback&provider=twitter');
        $this->options->set('redirecturi', Uri::base() . 'index.php?option=com_jfbconnect&task=authenticate.callback&provider=twitter');
        $this->options->set('authurl', 'https://twitter.com/i/oauth2/authorize');
        $this->options->set('tokenurl', 'https://api.twitter.com/2/oauth2/token');
        $this->options->set('response_type', 'code');
        $this->options->set('scope', implode(' ', $this->profile->getRequiredScope()));
        $this->options->set('rawurlencode', true);
        $this->options->set('code_challenge', $challenge);
        $this->options->set('code_challenge_method', 'plain');
        $this->options->set('code_verifier', $challenge);

        //Use this for sending profile requests later
        $creds = base64_encode($this->appId.':'.$this->secretKey);
        $this->options->set('code_challenge_creds', $creds);

        $headers = array();
        $headers['Authorization'] = "Basic " . $creds;
        $headers['Content-Type'] = "application/x-www-form-urlencoded"; //also do this one in the access token
        $this->options->set('code_challenge_headers', $headers);

        $this->client = new JFBConnectAuthenticationOauth2($this->options);

        $token = Factory::getApplication()->getUserState('com_jfbconnect.' . $this->systemName . '.token', null);
        if ($token)
        {
            $token = (array)json_decode($token);
            $this->client->setToken($token);
        }
        $this->client->initialize($this);
    }

    /* getProviderUserId
    * Gets the provider User IdFacebook. This is regardless of whether they are mapped to an
    *  existing Joomla account.
    */
    function getProviderUserId()
    {
        $app = Factory::getApplication();
        if ($app->getUserState('com_jfbconnect.twitter.provider_id', null) == null)
        {
            $profile = $this->profile->fetchProfile('me', 'id');
            $id = $profile->get('id');

            if (!empty($id))
                $app->setUserState('com_jfbconnect.twitter.provider_id', $id);
            else
                $app->setUserState('com_jfbconnect.twitter.provider_id', null);
        }
        return $app->getUserState('com_jfbconnect.twitter.provider_id');
    }

    function fetchNewScope($scope)
    {
        $session = Factory::getSession();
        // With Twitter, we can't check if a scope is granted, so we need to always fetch new scope in addition to
        // previous scope. We also need to check if we're coming back from a previous scope fetch and just proceed if so
        // That prevents authentication looping.
        $alreadyFetching = $session->get('jfbconnect.twitter.fetchingscope', false);
        if (!$alreadyFetching) {
            Factory::getSession()->set('jfbconnect.twitter.fetchingscope', true);
            // Clear the return code that may already be set, allowing for authentication to happen again
            Factory::getApplication()->input->set('code', null);
            $this->client->setOption('scope', implode(' ', $this->profile->getRequiredScope()) . ' ' . implode(' ', $scope));
            $this->client->authenticate();
        }
    }

    public function onAfterRender()
    {
        if (!$this->needsJavascript)
            return;

        $app = Factory::getApplication();
        $body = $app->getBody();
        $javascript =
            <<<EOT
        <script>
        window.twttr = (function (d,s,id) {
          var t, js, fjs = d.getElementsByTagName(s)[0];
          if (d.getElementById(id)) return; js=d.createElement(s); js.id=id;
          js.src="https://platform.twitter.com/widgets.js"; fjs.parentNode.insertBefore(js, fjs);
          return window.twttr || (t = { _e: [], ready: function(f){ t._e.push(f) } });
        }(document, "script", "twitter-wjs"));
        twttr.ready(function (twttr) {
            // Now bind our custom intent events
            twttr.events.bind('tweet', jfbc.social.twitter.tweet);
        });
        </script>
EOT;
        if (preg_match('/\<body[\s\S]*?\>/i', $body, $matches))
        {
            $newBody = str_replace($matches[0], $matches[0] . $javascript, $body);
            $app->setBody($newBody);
        }
    }
    /** End System trigger calls */

    public function getLastError()
    {
        return $this->client->getLastError();
    }

}