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

// Probably should work toward extending the JFBConnectFacebookLibrary for this class.
// Too much intertwined in the root library right now.
class JFBConnectProfileLinkedin extends JFBConnectProfile
{
    /**
     *  Get all permissions that are required by LinkedIn for email, status, and/or profile, regardless
     *    of whether they're set to required in JFBConnect
     * @return array - list of permissions that are required
     */

    public function getRequiredScope()
    {
        return ["profile", "email", "openid"];
    }

    /* Fetch a user's profile based on the passed in array of fields
    * @return Registry with profile field values
    */
    public function fetchProfile($userId, $fields)
    {
        if (!is_array($fields))
            $fields = array($fields);

        if (in_array('first_name', $fields))
        {
            $fields[] = 'firstName';
            unset($fields[array_search('first_name', $fields)]);
        }
        if (in_array('last_name', $fields))
        {
            $fields[] = 'lastName';
            unset($fields[array_search('last_name', $fields)]);
        }
        if (in_array('full_name', $fields))
        {
            $fields[] = 'firstName';
            $fields[] = 'lastName';
            unset($fields[array_search('full_name', $fields)]);
        }
        if (in_array('email', $fields))
        {
            $fields[] = 'email-address';
            unset($fields[array_search('email', $fields)]);
        }
        if (in_array('middle_name', $fields))
            unset($fields[array_search('middle_name', $fields)]);

        $fields = array_unique($fields);

        $profile = new JFBConnectProfileDataLinkedin();
        if (!empty($fields))
        {
            $url = 'https://api.linkedin.com/v2/userinfo';
            try
            {
                $data = $this->provider->client->query($url);
                $body = JFBConnectUtilities::getResponseBody($data);
                $data = json_decode($body, true);
                $profile->loadObject($data);

                $profile->set('firstName', $data['given_name']);
                $profile->set('lastName', $data['family_name']);
                $profile->set('emailAddress', $data['email']);
            }
            catch (Exception $e)
            {
                if (JFBCFactory::config()->get('facebook_display_errors'))
                    JFBCFactory::log($e->getMessage());
            }

            if (in_array('picture-url', $fields))
            {
                $profile->set('pictureUrl', $data['picture']);
            }

        }
        return $profile;
    }


    // nullForDefault - If the avatar is the default image for the social network, return null instead
    // Prevents the default avatars from being imported
    function getAvatarUrl($providerId, $nullForDefault = true, $params = null)
    {
        $avatarUrl = JFBCFactory::cache()->get('linkedin.avatar.' . $providerId);
        if ($avatarUrl === false)
        {
            // Access token needs to be set here for all queries to successfully perform API endpoints
            $joomlaId = JFBCFactory::usermap()->getJoomlaUserId($providerId, 'linkedin');
            $access_token = JFBCFactory::usermap()->getUserAccessToken($joomlaId, 'linkedin');
            if (!is_object($access_token) || ($access_token->created + $access_token->expires_in < time()))
            {
                $avatarUrl = '';
            }
            else
            {
                $this->provider->client->setToken((array)$access_token);

                $avatarUrl = 'https://api.linkedin.com/v2/userinfo';
                $jdata = $this->provider->client->query($avatarUrl);
                $body = JFBConnectUtilities::getResponseBody($jdata);
                $data = json_decode($body, true);

                $avatarUrl = $data['picture'];
                if ($avatarUrl == "")
                    $avatarUrl = null;
                JFBCFactory::cache()->store($avatarUrl, 'linkedin.avatar.' . $providerId);
            }
        }
        return $avatarUrl;
    }
}

class JFBConnectProfileDataLinkedin extends JFBConnectProfileData
{
    public function get($path, $default = "")
    {
        $value = $default;

        if ($path == 'full_name')
            return parent::get('firstName') . ' ' . parent::get('lastName');
        else if ($path == 'email')
            return parent::get('emailAddress');
        else if ($path == "middle_name")
            return "";

        if ($path != 'id')
        {
            if ($path == "first_name" || $path == "last_name")
                $path = str_replace('_', '-', $path);
            // Make the path into a JSON key value
            $parts = explode('-', $path);
            $parts = array_map('ucfirst', $parts);
            $path = implode('', $parts);
            $path = lcfirst($path);
        }

        if ($this->exists($path))
            $value = parent::get($path, $default);

        return $value;
    }
}