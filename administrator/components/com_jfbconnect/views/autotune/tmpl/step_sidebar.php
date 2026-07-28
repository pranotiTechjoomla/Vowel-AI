<?php
/**
 * @package         JFBConnect
 * @copyright (c)   2009-2023 by SourceCoast - All Rights Reserved
 * @license         http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 * @version         Release v9.1.55
 * @build-date      2023/11/27
 */

defined('_JEXEC') or die;
?>
<div class="col-md-3 autotune ">
    <div class="sidebar-nav p-2 my-2">
        <ul class="nav flex-column">
            <li class="nav-header">Steps</li>
            <?php

            $currentLayout = $this->getLayout();
            foreach ($this->autotuneSteps as $step)
            {
                $class = ($step['task'] == $currentLayout) ? 'class="active"' : '';
                echo '<li ' . $class . '>';
                echo '<a href="index.php?option=com_jfbconnect&view=autotune&task=' . $step['task'] . '">' . $step['name'] . '</a></li>';
            }
            ?>
        </ul>
    </div>
</div>