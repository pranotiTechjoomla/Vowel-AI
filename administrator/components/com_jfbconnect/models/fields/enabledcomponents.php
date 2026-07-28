<?php
/**
 * @package         JFBConnect
 * @copyright (c)   2009-2023 by SourceCoast - All Rights Reserved
 * @license         http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 * @version         Release v9.1.55
 * @build-date      2023/11/27
 */

defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Form\FormHelper;

jimport('joomla.form.helper');
FormHelper::loadFieldClass('list');

use Joomla\Utilities\ArrayHelper as ArrayHelper;

class JFormFieldEnabledComponents extends \Joomla\CMS\Form\Field\ListField
{
    public $type = 'EnabledComponents';

    protected function getInput()
    {
        $skipComponents = JFBCFactory::config()->get('social_graph_skip_components', array());
        //$blocked = unserialize($skipComponents); //we do the unserialize in the config model
        $this->value = $skipComponents;
        return parent::getInput();
    }

    protected function getOptions()
    {
        $options = array();
        $options[] = HTMLHelper::_('select.option', "--", Text::_('COM_JFBCONNECT_OPENGRAPH_SETTINGS_SKIP_COMPONENTS_NONE'));

        $components = $this->getComponents();
        $options = array_merge($options, $components);
        return $options;
    }

    //Com_users/helpers/debug.php
    protected function getComponents()
    {
        // Initialise variable.
        $db = Factory::getDbo();
        $query = $db->getQuery(true)
            ->select('name AS text, element AS value')
            ->from('#__extensions')
            ->where('enabled >= 1')
            ->where('type =' . $db->quote('component'));

        $items = $db->setQuery($query)->loadObjectList();

        if (count($items))
        {
            $lang = Factory::getApplication()->getLanguage();

            foreach ($items as &$item)
            {
                // Load language
                $extension = $item->value;
                $source = JPATH_ADMINISTRATOR . '/components/' . $extension;
                $lang->load("$extension.sys", JPATH_ADMINISTRATOR, null, false, true)
                || $lang->load("$extension.sys", $source, null, false, true);

                // Translate component name
                $item->text = strip_tags(Text::_($item->text)) . ' ('.$item->value.')';
            }

            // Sort by component name
            $items = ArrayHelper::sortObjects($items, 'text', 1, true, true);
        }

        return $items;
    }
}
