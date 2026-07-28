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
use Joomla\CMS\Router\Route;

?>
<ul class="menu_types">

    <?php
    if (count($this->plugins) > 0)
    {
        foreach ($this->plugins as $plugin) : ?>
            <li>
                <dl class="menu_type">
                    <dt><?php echo $plugin->extensionName;?></dt>
                    <dd>
                        <ul>
                            <?php foreach ($plugin->supportedObjects as $key => $value): ?>
                                <li><a class="choose_type"
                                       href="#" onclick="top.location = '<?php echo Route::_('index.php?option=com_jfbconnect&controller=opengraph&task=objectedit&plugin=' . $plugin->pluginName . '&name=' . $value); ?>';">
                                        <?php echo $key;?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </dd>
                </dl>
            </li>
        <?php endforeach;
    } else
        echo "<br/><br/><p>".Text::_('COM_JFBCONNECT_OPENGRAPH_OBJECTCREATE_WARNING')."</p>";
    ?>
</ul>
