<?php
/**
 * @package         JFBConnect
 * @copyright (c)   2009-2023 by SourceCoast - All Rights Reserved
 * @license         http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 * @version         Release v9.1.55
 * @build-date      2023/11/27
 */

defined('_JEXEC') or die;

if ($userIntro != '') {
    echo '<div class="jfbcsocialshare_desc">'.$userIntro."</div>";
}
?>
    <div style="<?php echo $groupStyles;?> z-index: 99; overflow: visible;display:none" class="jfbcsocialshare scsocialbuttons <?php echo $layout. ' '.$orientation;?>">
        <?php
        if($linkedinEnable)
        {
            echo '{JLinkedShare' . $href . $renderKeyString . '}';
        }

        if($twitterEnable)
        {
            echo '{SCTwitterShare' . $href . ' layout='. $layout . $renderKeyString . '}';
        }

        if ($facebookEnable)
        {
            echo '{JFBCLike'.$href.
                ' layout='.$layout.
                ' show_faces='.$facebookShowFacesValue.
                ' share='.$facebookShowShareButtonValue.
                ' width='.$facebookWidth.
                ' height='.$facebookHeight.
                ' action='.$facebookVerb.
                ' colorScheme='.$facebookColorScheme.
                ' ref='.$facebookRef.
                $renderKeyString.
                '}';
        }
        else if($facebookShareEnable)
        {
            if($layout == 'standard' || $layout == 'button')
                $style = 'button';
            else if($layout == 'box_count')
                $style = 'box_count';
            else
                $style = 'button_count';

            echo '{JFBCShare layout=' . $style . ' width=' . $facebookWidth . $href . $renderKeyString . '}';
        }
        ?>
    </div><div style="clear:left"></div>
    <script>
        jfbcJQuery(document).ready(function() {
            jfbc.social.share();
        });
    </script>
<?php
require(JPATH_ROOT.'/components/com_jfbconnect/assets/poweredBy.php');
?>