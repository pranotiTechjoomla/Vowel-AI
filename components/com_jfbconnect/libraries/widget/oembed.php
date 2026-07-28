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

use Joomla\CMS\Language\Text;
use Joomla\CMS\Http\Http;

class JFBConnectProviderWidgetOembed extends JFBConnectWidget
{
    public $name = 'oEmbed';
    public $systemName = "oembed";

    protected $http = null;
    protected $response = null;
    protected $options = null;

    function __construct($provider, $fields, $className)
    {
        parent::__construct($provider, $fields);

        $this->className = $className;
    }

    protected function query()
    {
        try
        {
            $transport = new JFBConnectJoomlaHttpTransportCurl($this->options);
        }
        catch (Exception $e)
        {
            JFBCFactory::log('JFBConnect requires the CURL PHP extension to be installed and callable.', 'error');
            $transport = null;
        }

        $this->http = new Http($this->options, $transport);

        $url = $this->buildQuery();
        $extraQuery = $this->buildExtraQuery();

        $response = $this->http->get($url.$extraQuery);
        $body = JFBConnectUtilities::getResponseBody($response);
        $code = JFBConnectUtilities::getResponseCode($response);

        if ($code < 200 || $code >= 400)
        {
            throw new RuntimeException('Error code ' . $code . ' received requesting data: ' . $body . '.');
        }
        return $response;
    }

    protected function buildQuery()
    {
        $url = $this->http->getOption('oembed_url').'?';

        if ($this->http->getOption('url'))
        {
            $url .= 'url=' . urlencode($this->http->getOption('url'));
            $url .= '&';
        }
        else if ($this->http->getOption('href'))
        {
            $url .= 'url=' . urlencode($this->http->getOption('href'));
            $url .= '&';
        }

        if ($this->http->getOption('maxwidth'))
        {
            $url .= 'maxwidth=' . urlencode($this->http->getOption('maxwidth'));
        }

        if ($this->http->getOption('maxheight'))
        {
            $url .= '&maxheight=' . urlencode($this->http->getOption('maxheight'));
        }

        $url .= '&format=';
        $url .= $this->http->getOption('format') ? urlencode($this->http->getOption('format')) : 'json';

        return $url;
    }

    protected function buildExtraQuery()
    {
        $extraurl = '';
        return $extraurl;
    }

    //override for other reponse format
    public function getData()
    {
        try
        {

            $key = strtolower($this->systemName) . '.' . strtolower($this->provider->systemName);
            $key .= '.' . strtolower(str_replace(' ', '_',$this->name)). '.' . md5($this->options->toString());

            //add caching capability
            $this->response = JFBCFactory::cache()->get($key);
            if ($this->response === false)
            {
                $data = $this->query();

                if (JFBConnectUtilities::getResponseCode($data) == 200)
                {
                    $body = JFBConnectUtilities::getResponseBody($data);
                    $this->response = json_decode($body, true);

                    if(is_array( $this->response ))
                    {
                        $this->response = (object) $this->response;
                    }

                    // Perform the curl Request and get $response
                    JFBCFactory::cache()->store($this->response, $key);
                }
            }
        }
        catch (Exception $e)
        {
            if (JFBCFactory::config()->get('facebook_display_errors'))
                JFBCFactory::log($e->getMessage());
        }
    }

    protected function getTagHtml()
    {
        $type = '';
        $tag = '';
        $this->getData();

        //we get the type directly from the response
        if(isset($this->response->type))
            $type = $this->response->type;

        switch($type)
        {
            case 'photo':
                $tag .= $this->getTagHtmlPhoto();
                break;
            case 'video':
                $tag .= $this->getTagHtmlVideo();
                break;
            case 'link':
                $tag .= $this->getTagHtmlLink();
                break;
            case 'rich':
                $tag .= $this->getTagHtmlRich();
                break;
            default:
                $tag .= sprintf(Text::_('COM_JFBCONNECT_WIDGET_OEMBED_TYPE_SUPPORT_ERROR'), $type);
                break;
        }

        return $tag;
    }

    protected function getTagHtmlPhoto()
    {
        $tag = '';
        if(isset($this->response->url))
        {
            $tag = '<img width="'.$this->response->width.'" height="'.$this->response->height.'" src="'.$this->response->url.'" alt="'.$this->response->title.'" />';
        }

        return $tag;
    }

    protected function getTagHtmlVideo()
    {
        return isset($this->response->html) ? $this->response->html : '';
    }

    protected function getTagHtmlLink()
    {
        return '';
    }

    protected function getTagHtmlRich()
    {
        return isset($this->response->html) ? $this->response->html : '';
    }
}