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

class JFBConnectProviderFacebookWidgetPageplugin extends JFBConnectProviderFacebookWidget
{
    var $name = "Page Plugin";
    var $systemName = "pageplugin";
    var $className = "sc_facebookpageplugin";
    var $tagName = "scfacebookpageplugin";
    var $examples = array (
        '{SCFacebookPagePlugin}',
        '{SCFacebookPagePlugin height=200 width=200 href=http://www.facebook.com/SourceCoast show_faces=true hide_cover=false tabs=timeline,events}'
    );

    protected function getTagHtml()
    {
        $tabs = $this->getParamValueEx('tabs', null, null, '');
        if($tabs == '')
        {
            $tabsList = array();
            if($this->getParamValueEx('tabs_timeline', null, 'boolean', 'false') == 'true')
                $tabsList[] = 'timeline';
            if($this->getParamValueEx('tabs_events', null, 'boolean', 'false') == 'true')
                $tabsList[] = 'events';
            if($this->getParamValueEx('tabs_messages', null, 'boolean', 'false') == 'true')
                $tabsList[] = 'messages';

            $tabs = implode(',', $tabsList);
        }

        $tag = '<div class="fb-page"';
        $tag .= $this->getField('show_faces', null, 'boolean', 'true', 'data-show-facepile');
        $tag .= $this->getFieldAttribute('data-tabs', $tabs);
        $tag .= $this->getField('hide_cover', null, 'boolean', 'false', 'data-hide-cover');
        $tag .= $this->getField('width', null, null, '', 'data-width');
        $tag .= $this->getField('height', null, null, '', 'data-height');
        $tag .= $this->getField('href', 'url', null, '', 'data-href');
        $tag .= $this->getField('small_header', null, 'boolean', 'false', 'data-small-header');
        $tag .= $this->getField('adapt_width', null, 'boolean', 'true', 'data-adapt-container-width');
        $tag .= $this->getField('hide_cta', null, 'boolean', 'false', 'data-hide-cta');
        $tag .= $this->getField('lazy', null, 'boolean', 'true', 'data-lazy');
        $tag .= '></div>';
        return $tag;
    }
}
