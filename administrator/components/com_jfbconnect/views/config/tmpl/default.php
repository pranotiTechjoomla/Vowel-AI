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
use Joomla\CMS\HTML\HTMLHelper;

?>
<div class="sourcecoast ns-bs5">
    <form method="post" id="adminForm" name="adminForm" class="form-horizontal">
        <?php
        $this->tabsStart('myTab', 'config_general');

        $this->tabStart('myTab', 'config_general', Text::_('COM_JFBCONNECT_CONFIG_MENU_GENERAL'));
        $this->formDisplay('config');
        $this->tabEnd();
        $this->tabStart('myTab', 'advanced_config', Text::_('COM_JFBCONNECT_CONFIG_MENU_ADVANCED'));
        $this->formDisplay('advanced_config');
        $this->tabEnd();

        $this->tabsEnd();
        ?>

        <input type="hidden" name="option" value="com_jfbconnect" />
        <input type="hidden" name="controller" value="config" />
        <input type="hidden" name="cid[]" value="0" />
        <input type="hidden" name="task" value="" />
        <?php echo HTMLHelper::_('form.token'); ?>

    </form>
</div>