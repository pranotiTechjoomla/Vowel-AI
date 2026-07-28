<?php
/**
 * @package         JFBConnect
 * @copyright (c)   2009-2023 by SourceCoast - All Rights Reserved
 * @license         http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 * @version         Release v9.1.55
 * @build-date      2023/11/27
 */

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Form\FormHelper;

jimport('joomla.form.helper');
FormHelper::loadFieldClass('list');

class JFormFieldChannelOutboundTypes extends \Joomla\CMS\Form\Field\ListField
{
    public $type = 'ChannelOutbound';

    protected function getOptions()
    {
        $options = array();
        $options[] = HTMLHelper::_('select.option', "--", "-- Select a Channel --");

        $p = $this->form->getValue('provider');
        if ($p && $p != '--')
        {
            JFBConnectUtilities::loadLanguage('plg_jfbconnect_provider_' . strtolower($p), JPATH_ADMINISTRATOR);

            $provider = JFBCFactory::provider($p);

            if($provider != null) //Null if disabled plugin
            {
                $channels = $provider->getChannelsOutbound();
                foreach ($channels as $c) {
                    $options[] = HTMLHelper::_('select.option', strtolower($c->name), $c->name);
                }
            }
        }
        return $options;
    }
}