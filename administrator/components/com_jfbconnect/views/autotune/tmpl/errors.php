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

jimport('joomla.html.sliders');

?>
<div class="sourcecoast ns-bs5">
    <div class="row">
        <?php include('step_sidebar.php'); ?>
        <div class="col-md-9 mt-2 autotune">
            <form method="post" id="adminForm" name="adminForm">

                <iframe src="<?php echo $this->iframeUrl ?>" width="99%" height="500px"></iframe>
                <input type="hidden" name="option" value="com_jfbconnect" />
                <input type="hidden" name="view" value="autotune" />
                <input type="hidden" name="task" value="startAutoTune" />
            </form>
        </div>
    </div>
</div>
<div class="clear:both"></div>