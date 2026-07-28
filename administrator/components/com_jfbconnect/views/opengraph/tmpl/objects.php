<?php
/**
 * @package         JFBConnect
 * @copyright (c)   2009-2023 by SourceCoast - All Rights Reserved
 * @license         http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 * @version         Release v9.1.55
 * @build-date      2023/11/27
 */

// no direct access
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\HTML\HTMLHelper;

$input = Factory::getApplication()->input;
?>
<div class="sourcecoast ns-bs5">
    <form action="index.php" method="post" name="adminForm" id="adminForm">
        <table class="adminlist table table-striped">
            <thead>
            <tr>
                <th>#</th>
                <th></th>
                <th class="title"><?php echo Text::_('COM_JFBCONNECT_OPENGRAPH_OBJECTS_NAME_LABEL');?></th>
                <th><?php echo Text::_('COM_JFBCONNECT_OPENGRAPH_OBJECTS_EXTENSION_LABEL');?></th>
                <th><?php echo Text::_('COM_JFBCONNECT_OPENGRAPH_OBJECTS_OBJECTTYPE_LABEL');?></th>
                <th><?php echo Text::_('JPUBLISHED');?></th>
                <th><?php echo Text::_('JGLOBAL_MODIFIED');?></th>
                <th><?php echo Text::_('COM_JFBCONNECT_OPENGRAPH_OBJECTS_ID_LABEL');?></th>
            </tr>
            </thead>
            <tbody>
            <?php
            if ($this->objects)
            {
                $key = 0;
                foreach ($this->objects as $object) :
                    $pluginState = (PluginHelper::isEnabled('opengraph', $object->plugin))? "" : Text::_('COM_JFBCONNECT_OPENGRAPH_PLUGINS_DISABLED_WARNING');
                    ?>
                    <tr class="row<?php echo ($key % 2); ?>">
                        <?php $key++; ?>
                        <td><?php echo $key; ?></td>
                        <td><?php echo $checked = HTMLHelper::_('grid.id', $key, $object->id); ?></td>
                        <td>
                            <a href="<?php echo Route::_('index.php?option=com_jfbconnect&controller=opengraph&task=objectedit&plugin=' . $object->plugin . '&name=' . $object->system_name . '&id=' . $object->id); ?>"><?php echo $object->display_name; ?></a>
                        <td class="center"><?php echo ucwords($object->plugin . " - " . $object->system_name).$pluginState; ?></td>
                        <td class="center"><?php echo $object->type ?></td>
                        <td class="center"><?php echo HTMLHelper::_('jgrid.published', $object->published, $key, 'ogobjects.', false); ?></td>
                        <td class="center"><?php echo $object->modified ?></td>
                        <td class="center"><?php echo $object->id ?></td>
                    </tr>
                <?php
                endforeach;
            }
            ?>
            </tbody>
            <!-- <tfoot>
            <tr>
                <td colspan="8"><?php  #echo $this->page->getListFooter(); ?></td>
            </tr>
            </tfoot>-->
        </table>

        <input type="hidden" name="option" value="com_jfbconnect"/>
        <input type="hidden" name="view" value="<?php echo $input->get('view'); ?>"/>
        <input type="hidden" name="task" value="<?php echo $input->get('task'); ?>"/>
        <input type="hidden" name="formtype" value="object"/>
        <input type="hidden" name="boxchecked" value="0"/>
        <?php echo HTMLHelper::_('form.token'); ?>
    </form>
</div>
