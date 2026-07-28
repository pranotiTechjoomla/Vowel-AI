<?php 

use Joomla\CMS\Language\Text;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

$user = Factory::getUser();

$customFields = FieldsHelper::getFields('com_users.user', JFactory::getUser($user->id), true);

foreach($customFields as $field)
{
	
	$fieldsArray[$field->name] = $field;
}

?>
<?php 
if((!empty($enrolledTrainingCount)) || (!empty($upComingTrainingCount)))
{
?>
<div class="count-cover my-30">
    <div id="" class="count-sppb-section">
        <div class="count-sppb-container-inner">
            <div class="row">
                <div class="col-md-3 col-sm-3 col-xs-12 mb-30" id="">
                    <div id="" class="count-sppb-column">
                        <div class="count-sppb-column-addons">
                            <?php if ($enrolledTrainingCount !==0) { ?>
                                <a href="#my-enrolled-training">
                                    <div id="count-sppb-addon-wrapper" class="animated-sppb-addon-wrapper">
                                        <div id="" class="clearfix animated-cover">
                                            <div
                                                class="count-sppb-addon count-sppb-addon-animated-number count-sppb-text-left  animated-number-position-top">
                                                <div class="count-sppb-addon-content">
                                                    <div class="count-sppb-animated-number" id="enrolledTrainingCount"><?php echo  $enrolledTrainingCount;?>
                                                    </div>
                                                    <div class="count-sppb-animated-number-title"><?php echo Text::_('MOD_CUSTOM_DASHBOARD_ENROLLED_TRAININGS');?></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div id="count-sppb-addon-wrapper" class="image-sppb-addon-wrapper">
                                        <div id="" class="clearfix image-cover-div">
                                            <div class="count-sppb-addon count-sppb-addon-single-image count-sppb-text-left stat-img">
                                                <div class="count-sppb-addon-content">
                                                    <div class="count-sppb-addon-single-image-container"><img class="count-sppb-img-responsive"
                                                            src="/images/enrolled-training.png" alt="Image" title=""
                                                            loading="lazy"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </a>
                            <?php } else { ?>
                                <div id="count-sppb-addon-wrapper" class="animated-sppb-addon-wrapper">
                                    <div id="" class="clearfix animated-cover">
                                        <div
                                            class="count-sppb-addon count-sppb-addon-animated-number count-sppb-text-left  animated-number-position-top">
                                            <div class="count-sppb-addon-content">
                                                <div class="count-sppb-animated-number" id="enrolledTrainingCount"><?php echo  $enrolledTrainingCount;?>
                                                </div>
                                                <div class="count-sppb-animated-number-title"><?php echo Text::_('MOD_CUSTOM_DASHBOARD_ENROLLED_TRAININGS');?></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div id="count-sppb-addon-wrapper" class="image-sppb-addon-wrapper">
                                    <div id="" class="clearfix image-cover-div">
                                        <div class="count-sppb-addon count-sppb-addon-single-image count-sppb-text-left stat-img">
                                            <div class="count-sppb-addon-content">
                                                <div class="count-sppb-addon-single-image-container"><img class="count-sppb-img-responsive"
                                                        src="/images/enrolled-training.png" alt="Image" title=""
                                                        loading="lazy"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-3 col-xs-12 mb-30" id="">
                    <div id="" class="count-sppb-column">
                        <div class="count-sppb-column-addons">
                        <?php if ($onlineTrainingCount !==0) { ?>
                            <a href="#my-ongoing-training">
                                <div id="count-sppb-addon-wrapper" class="animated-sppb-addon-wrapper">
                                    <div id="" class="clearfix animated-cover">
                                        <div
                                            class="count-sppb-addon count-sppb-addon-animated-number count-sppb-text-left  animated-number-position-top">
                                            <div class="count-sppb-addon-content">
                                                <div class="count-sppb-animated-number" id="onlineTrainingCount"><?php echo  $onlineTrainingCount;?>
                                                </div>
                                                <div class="count-sppb-animated-number-title"><?php echo Text::_('MOD_CUSTOM_DASHBOARD_ONLINE_TRAININGS');?></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div id="count-sppb-addon-wrapper" class="image-sppb-addon-wrapper">
                                    <div id="" class="clearfix image-cover-div">
                                        <div class="count-sppb-addon count-sppb-addon-single-image count-sppb-text-left stat-img">
                                            <div class="count-sppb-addon-content">
                                                <div class="count-sppb-addon-single-image-container"><img class="count-sppb-img-responsive"
                                                        src="/images/completd-training.png" alt="Image" title=""
                                                        loading="lazy"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        <?php } else { ?>
                            <div id="count-sppb-addon-wrapper" class="animated-sppb-addon-wrapper">
                                <div id="" class="clearfix animated-cover">
                                    <div
                                        class="count-sppb-addon count-sppb-addon-animated-number count-sppb-text-left  animated-number-position-top">
                                        <div class="count-sppb-addon-content">
                                            <div class="count-sppb-animated-number" id="onlineTrainingCount"><?php echo  $onlineTrainingCount;?>
                                            </div>
                                            <div class="count-sppb-animated-number-title"><?php echo Text::_('MOD_CUSTOM_DASHBOARD_ONLINE_TRAININGS');?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div id="count-sppb-addon-wrapper" class="image-sppb-addon-wrapper">
                                <div id="" class="clearfix image-cover-div">
                                    <div class="count-sppb-addon count-sppb-addon-single-image count-sppb-text-left stat-img">
                                        <div class="count-sppb-addon-content">
                                            <div class="count-sppb-addon-single-image-container"><img class="count-sppb-img-responsive"
                                                    src="/images/completd-training.png" alt="Image" title=""
                                                    loading="lazy"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php } ?>
                            
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-3 col-xs-12 mb-30" id="">
                    <div id="" class="count-sppb-column">
                        <div class="count-sppb-column-addons">
                        <?php if ($completedTrainingCount !==0) { ?>
                            <a href="#my-completed-training">
                                <div id="count-sppb-addon-wrapper" class="animated-sppb-addon-wrapper">
                                    <div id="" class="clearfix animated-cover">
                                        <div
                                            class="count-sppb-addon count-sppb-addon-animated-number count-sppb-text-left  animated-number-position-top">
                                            <div class="count-sppb-addon-content">
                                                <div class="count-sppb-animated-number" id="completedTrainingCount"><?php echo  $completedTrainingCount;?>
                                                </div>
                                                <div class="count-sppb-animated-number-title"><?php echo Text::_('MOD_CUSTOM_DASHBOARD_COMPLETED_TRAININGS');?></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div id="count-sppb-addon-wrapper" class="image-sppb-addon-wrapper">
                                    <div id="" class="clearfix image-cover-div">
                                        <div class="count-sppb-addon count-sppb-addon-single-image count-sppb-text-left stat-img">
                                            <div class="count-sppb-addon-content">
                                                <div class="count-sppb-addon-single-image-container"><img class="count-sppb-img-responsive"
                                                        src="/images/upcoming-traing.png" alt="Image" title=""
                                                        loading="lazy"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </a>
                        <?php } else { ?>
                            <div id="count-sppb-addon-wrapper" class="animated-sppb-addon-wrapper">
                                <div id="" class="clearfix animated-cover">
                                    <div
                                        class="count-sppb-addon count-sppb-addon-animated-number count-sppb-text-left  animated-number-position-top">
                                        <div class="count-sppb-addon-content">
                                            <div class="count-sppb-animated-number" id="completedTrainingCount"><?php echo  $completedTrainingCount;?>
                                            </div>
                                            <div class="count-sppb-animated-number-title"><?php echo Text::_('MOD_CUSTOM_DASHBOARD_COMPLETED_TRAININGS');?></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div id="count-sppb-addon-wrapper" class="image-sppb-addon-wrapper">
                                <div id="" class="clearfix image-cover-div">
                                    <div class="count-sppb-addon count-sppb-addon-single-image count-sppb-text-left stat-img">
                                        <div class="count-sppb-addon-content">
                                            <div class="count-sppb-addon-single-image-container"><img class="count-sppb-img-responsive"
                                                    src="/images/upcoming-traing.png" alt="Image" title=""
                                                    loading="lazy"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php } ?>
                        </div>
                    </div>
                </div>
                <div class="col-md-3 col-sm-3 col-xs-12 mb-30" id="">
                    <div id="" class="count-sppb-column">
                        <div class="count-sppb-column-addons">
                        <?php if ($upComingTrainingCount !==0) { ?>
                            <a href="#my-upcoming-training">
                                <div id="count-sppb-addon-wrapper" class="animated-sppb-addon-wrapper">
                                    <div id="" class="clearfix animated-cover">
                                        <div
                                            class="count-sppb-addon count-sppb-addon-animated-number count-sppb-text-left  animated-number-position-top">
                                            <div class="count-sppb-addon-content">
                                                <div class="count-sppb-animated-number" id="upComingTrainingCount"><?php echo  $upComingTrainingCount;?>
                                                </div>
                                                <div class="count-sppb-animated-number-title"><?php echo Text::_('MOD_CUSTOM_DASHBOARD_UPCOMING_TRAININGS');?></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div id="count-sppb-addon-wrapper" class="image-sppb-addon-wrapper">
                                    <div id="" class="clearfix image-cover-div">
                                        <div class="count-sppb-addon count-sppb-addon-single-image count-sppb-text-left stat-img">
                                            <div class="count-sppb-addon-content">
                                                <div class="count-sppb-addon-single-image-container"><img class="count-sppb-img-responsive"
                                                        src="/images/ongoing-training.png" alt="Image" title=""
                                                        loading="lazy"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </a>
                            <?php } else { ?>
                                <div id="count-sppb-addon-wrapper" class="animated-sppb-addon-wrapper">
                                    <div id="" class="clearfix animated-cover">
                                        <div
                                            class="count-sppb-addon count-sppb-addon-animated-number count-sppb-text-left  animated-number-position-top">
                                            <div class="count-sppb-addon-content">
                                                <div class="count-sppb-animated-number" id="upComingTrainingCount"><?php echo  $upComingTrainingCount;?>
                                                </div>
                                                <div class="count-sppb-animated-number-title"><?php echo Text::_('MOD_CUSTOM_DASHBOARD_UPCOMING_TRAININGS');?></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div id="count-sppb-addon-wrapper" class="image-sppb-addon-wrapper">
                                    <div id="" class="clearfix image-cover-div">
                                        <div class="count-sppb-addon count-sppb-addon-single-image count-sppb-text-left stat-img">
                                            <div class="count-sppb-addon-content">
                                                <div class="count-sppb-addon-single-image-container"><img class="count-sppb-img-responsive"
                                                        src="/images/ongoing-training.png" alt="Image" title=""
                                                        loading="lazy"></div>
                                            </div>
                                        </div>
                                    </div>
                                </div>                        
                            <?php } ?>
                           
                        </div>
                    </div>
                </div>
                
                
            </div>
        </div>
    </div>
</div>	
<?php 
}?>
<script>
//     document.addEventListener("DOMContentLoaded", () => {
//  function counter(id, start, end, duration) {
//   let obj = document.getElementById(id),
//    current = start,
//    range = end - start,
//    increment = end >= start ? 1 : -1,
//    step = Math.abs(Math.floor(duration / range)),
//    timer = setInterval(() => {
//     current += increment;
//     obj.textContent = current;
//     if (current == end) {
//      clearInterval(timer);
//     }
//    }, step);
//  }
//  counter("enrolledTrainingCount", 0,<?php echo $enrolledTrainingCount?>, 1000);
//  counter("onlineTrainingCount", 0, <?php echo $onlineTrainingCount?>, 1000);
//  counter("upComingTrainingCount", 0, <?php echo $upComingTrainingCount?>, 1000);
//  counter("completedTrainingCount", 0, <?php echo $completedTrainingCount?>, 1000);
// });
jQuery('.count-sppb-animated-number').each(function () {
    jQuery(this).prop('Counter',0).animate({
        Counter: jQuery(this).text()
    }, {
        duration:1000,
        easing: 'swing',
        step: function (now) {
            jQuery(this).text(Math.ceil(now));
        }
    });
})

</script>