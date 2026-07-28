<?php
/**
 * @package         JFBConnect
 * @copyright (c)   2009-2023 by SourceCoast - All Rights Reserved
 * @license         http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 * @build-date      2023/11/27
 */

// Check to ensure this file is included in Joomla!
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;

jimport('sourcecoast.articleContent');
jimport('sourcecoast.openGraphPlugin');

include_once(JPATH_ROOT . '/administrator/components/com_easysocial/includes/foundry.php');

class plgOpenGraphEasySocial extends OpenGraphPlugin
{
    var $avatarFolder;

    protected function init()
    {
        $this->extensionName = "EasySocial";
        $this->supportedComponents[] = 'com_easysocial';

        // Default Open Graph tags are set for profile, album, and group pages even if the admin hasn't defined object types for those pages
        $this->setsDefaultTags = true;

        // Define all types of pages this component can create and would be 'objects'
        $this->addSupportedObject("Photo", "photos");
        $this->addSupportedObject("Album", "albums");
        $this->addSupportedObject("Profile", "profile");

        $avatarsPath    = FD::cleanPath( ES::config()->get( 'avatars.storage.container' ) );
        $this->avatarFolder     = Uri::root() . $avatarsPath . '/users/';
    }

    protected function findObjectType($queryVars)
    {
        // Setup Object type for page
        $layout = array_key_exists('layout', $queryVars) ? $queryVars['layout'] : '';
        $view = array_key_exists('view', $queryVars) ? $queryVars['view'] : '';

        $objectTypes = $this->getObjects($view);
        $object = null;

        if ($view == 'profile' ||
            ($view == 'photos' && $layout == 'item') ||
            ($view == 'albums' && $layout == "item")
        )
        {
            // If there's an object, that's the one we want since we don't current support multiple profile types
            if (array_key_exists('0', $objectTypes))
                $object = $objectTypes[0];
        }
        return $object;
    }

    protected function setOpenGraphTags()
    {
        $view = $this->app->input->getCmd('view');
        $layout = $this->app->input->getCmd('layout');

        if ($view == 'profile')
        {
            // Set image from profile. Title and description are done by JFBConnect automatically
            // Get EasySocial user object
            $juser = $this->app->getIdentity();
            $joomlaId = $juser->id;
            $user = Foundry::user($joomlaId);

            if($user->avatars['medium'])
            {
                $avatarUrl = $this->avatarFolder.$joomlaId.'/'.$user->avatars['medium'];
                $this->addOpenGraphTag('image', $avatarUrl, false);
            }

            // Add the canonical URL to the profile
            $uri = Uri::getInstance();
            $url = $uri->toString(array('scheme', 'user', 'pass', 'host', 'port'));
            $url .= Route::_('index.php?option=com_easysocial&view=profile&id=' . $joomlaId, false);
            $this->addOpenGraphTag('url', $url, true);

            $this->skipOpenGraphTag('title');
        }
        else if ($view == 'albums' && $layout == 'item') //Album
        {
            $userId = $this->app->input->getInt('uid');
            $albumId = $this->app->input->getInt('id');
            $album = Foundry::albums($userId, 'albums', $albumId);
            /*
                        // EasySocial currently adds og:image tags to the page already
                        if($album->data->hasCover())
                        {
                            $image = $album->data->getCover();
                            $imageUrl = $image->getPath('original');
                            $this->addOpenGraphTag('image', $imageUrl, false);
                        }
            */
            if(isset($album->data->caption))
                $this->addOpenGraphTag('description', $album->data->caption, false);
            else if(isset($album->data->title))
                $this->addOpenGraphTag('description', $album->data->title, false);

            $this->skipOpenGraphTag('title');
        }
        else if ($view == 'photos' && $layout == 'item') //Individual Photo
        {
            $userId = $this->app->input->getInt('uid');
            $photoId = $this->app->input->getInt('id');
            $photo = Foundry::photo($userId, 'photos', $photoId);
            $this->addOpenGraphTag('description', $photo->data->caption, false);

            $this->skipOpenGraphTag('title');
        }
        else if ($view == 'groups' || $view == 'events')
        {
            $layoutType = $this->app->input->getCmd('type');

            $objectId = $this->app->input->getInt('id');
            if($view == 'groups')
                $obj = Foundry::group($objectId);
            else
                $obj = Foundry::event($objectId);

            if(isset($obj->cover) && $obj->cover)
            {
                $imagePath = $obj->cover->getSource();
                $this->addOpenGraphTag('image', $imagePath, false);
            }

            if($layout == 'item' && $layoutType == 'info')
            {
                $this->addOpenGraphTag('description', $obj->description, false);
            }
            else
            {
                $this->skipOpenGraphTag('description');
                $this->skipOpenGraphTag('title');
            }
        }
    }

}