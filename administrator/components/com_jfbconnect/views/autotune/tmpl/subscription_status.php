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
use Joomla\CMS\Uri\Uri;

$subStatus = $this->subStatus;
?>
<div class="clrlft"></div>
<div class="sourcecoast ns-bs5">
    <div class="row-fluid">
        <div class="col-md-12 autotune">
            <fieldset class="adminform">
                <legend><?php echo Text::_('COM_JFBCONNECT_AUTOTUNE_SUBSTATUS_LABEL');?></legend>
                <div>
                    <?php
                    foreach ($subStatus as $key => $msg)
                    {
                        echo '<div class="float-left" style="margin:0 10px;"><strong>' . ucwords(str_replace("_", " ", $key)) . ":</strong> " . $msg . '</div>';
                    }
                    echo '<div class="float-left" style="margin:0 10px;"><strong>Last Checked:</strong> ' . $this->subStatusUpdated . '</div>';
                    $url = base64_encode(Uri::getInstance()->toString());
                    echo '<div class="float-left" style="margin:0 10px;"><a href="'.Uri::base().'/index.php?option=com_jfbconnect&view=autotune&task=appRefresh&return='.$url.'">Refresh</a></div>';
                    ?>
                </div>
            </fieldset>
        </div>
    </div>
</div>