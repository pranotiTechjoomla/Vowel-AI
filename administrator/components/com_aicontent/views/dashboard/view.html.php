<?php
defined('_JEXEC') or die;

use Joomla\CMS\MVC\View\HtmlView;

class AicontentViewDashboard extends HtmlView
{
    public function display($tpl = null)
    {
        // The controller assigns it as 's3Files'
        $this->s3Files = $this->get('ListFromS3');
        $this->mobileLessons = $this->get('mobileLessons');
        parent::display($tpl);
    }
}
