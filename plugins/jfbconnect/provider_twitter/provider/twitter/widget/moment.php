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

use Joomla\Registry\Registry;

class JFBConnectProviderTwitterWidgetMoment extends JFBConnectProviderWidgetOembed
{
    public $examples = array (
        '{SCTwitterMoment url=https://twitter.com/i/moments/650667182356082688 maxwidth=550}'
    );

    function __construct($provider, $fields)
    {
        parent::__construct($provider, $fields, 'scTwitterMomentTag');

        $this->name = "Moment";
        $this->className = 'sc_twittermoment';
        $this->tagName = 'sctwittermoment';
        $this->systemName = "moment";

        $options = new Registry();
        $options->set('oembed_url', 'https://publish.twitter.com/oembed');

        $url = $this->getParamValueEx('url', null, null, '');
        if(!is_numeric($url) && !empty($url))
            $options->set('url', $url);

        $options->set('maxwidth', $this->getParamValueEx('maxwidth', null, null, '550'));

        $headers = array();
        $headers['Content-Type'] = 'application/json';
        $options->set('headers', $headers);

        $this->options = $options;
    }

    protected function buildExtraQuery()
    {
        $url = '';

        $id = $this->getParamValueEx('url', null, null, '');
        if(is_numeric($id) && !empty($id))
            $url .= '&id='.urlencode($id);

        $limit = $this->getParamValueEx('limit', null, null, '');
        if(!empty($limit))
            $url .= '&limit='.urlencode($limit);

        $url .= '&dnt='.urlencode($this->getParamValueEx('dnt', null, null, 'false'));
        $url .= '&omit_script=true';
        return $url;
    }
}
