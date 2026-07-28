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

$colClass = 'col-md-';

// Do some formatting on the text to turn links, hashtags and mentions into links
$message = $this->makeClickableLinks($this->message);
// @usernames
$message = preg_replace('#@([\\d\\w]+)#', '<a href="http://twitter.com/$1" target="_blank" rel="nofollow">$0</a>', $message);
// @hashtags
$message = preg_replace('/#([\\d\\w]+)/', '<a href="http://twitter.com/search?q=%23$1&src=hash" target="_blank" rel="nofollow">$0</a>', $message);

echo
    '<div class="twitter ' . $this->channelType . ' post row">
    <div class="'.$colClass.'12 author">';
if ($stream->options->get('show_provider'))
{
    echo '<div class="provider">';
    if($stream->options->get('show_post'))
        echo '<a href="'.$this->link.'" target="_blank">';
    echo '<img src="' . Uri::root(true) . '/media/sourcecoast/images/provider/twitter/icon.png" alt="Twitter Login"/>';
    if($stream->options->get('show_post'))
        echo '</a>';
    echo '</div>';
}
echo '<div class="author-details">
        <div class="author-image"><img src="' . $this->authorImage . '" alt="Author"/></div>
        <span class="screen-name">' . $this->authorScreenName . '</span><span class="author-name">' . $this->authorName . '</span>';
if ($stream->options->get('show_date'))
    echo '<div class="date">' . $date . '</div>';
echo '</div>';
echo '</div>'; //End author

echo '<div class="col-md-12">
        <div class="message '.$colClass.'12">' . $message . '</div>';
if($stream->options->get('show_post'))
    echo '<div class="link '.$colClass.'12"><a href="'.$this->link.'" target="_blank">'.Text::_('COM_JFBCONNECT_CHANNELS_LINK_TO_POST').'</a></div>';
echo '</div>';
if ($showLink == 'title')
{
    if ($this->thumbTitle != '')
    {
        ?>
        <div class="col-md-12">
            <div class="preview <?php echo $colClass;?>12">
                <div class="title"><a href="<?php echo $this->thumbLink; ?>" target="_blank" rel="nofollow"><?php echo $this->thumbTitle; ?></a></div>
            </div>
        </div>
        <?php
    }
}
else if ($showLink == 'full' && ($hasPageInfo || $hasPicture))
{
    ?>
    <div class="col-md-12">
        <div class="preview <?php echo $colClass;?>12">
            <div class="title"><a href="<?php echo $this->thumbLink; ?>" target="_blank" rel="nofollow"><?php echo $this->thumbTitle; ?></a></div>
            <?php if ($this->thumbPicture)
                echo '<div class="image"><img src="' . $this->thumbPicture . '" alt="Post Thumbnail"/></div>';
            if ($this->thumbCaption)
                echo '<div class="caption"><a href="' . $this->thumbLink . '" target="_blank" rel="nofollow">' . $this->thumbCaption . '</a></div>';
            if ($this->thumbDescription)
                echo '<div class="description"><a href="' . $this->thumbLink . '" target="_blank" rel="nofollow">' . $this->makeClickableLinks($this->thumbDescription) . '</a></div>';
            ?>
        </div>
    </div>
    <?php
}echo '</div>';