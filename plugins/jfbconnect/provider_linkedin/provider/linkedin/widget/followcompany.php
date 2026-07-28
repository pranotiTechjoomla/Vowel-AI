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

class JFBConnectProviderLinkedinWidgetFollowcompany extends JFBConnectWidget
{
    var $name = "Follow Company";
    var $systemName = "followcompany";
    var $className = "jlinkedFollowCompany";
    var $tagName = array("jlinkedfollowcompany","sclinkedinfollowcompany");
    var $examples = array (
        '{SCLinkedInFollowCompany companyid=365848}',
        '{SCLinkedInFollowCompany companyid=365848 counter=right}'
    );

    protected function getTagHtml()
    {
        $tag = '<script type="IN/FollowCompany"';
        $tag .= $this->getField('companyid', null, null, '', 'data-id');
        $tag .= $this->getField('counter', null, null, 'none', 'data-counter');
        $tag .= '></script>';
        return $tag;
    }
}
