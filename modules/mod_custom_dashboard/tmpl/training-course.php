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
//if((!empty($enrolledTrainingCount)) || (!empty($upComingTrainingCount)))
	//{
?>
<div class="my-30">
    <div id="" class="count-sppb-section tjBs3">
        <div class="count-sppb-container-inner">
            <div class="row d-flex flex-wrap">
                <div class="col-md-6 col-sm-12 col-xs-12 mb-20">
                    <div><h3 class="heading">Classroom Trainings</h3></div>
                    <div class="row mx-0 count-cover">
                        <div class="col-md-6 col-sm-6 col-xs-12 px-0 mb-30" id="">
                            <div id="" class="count-sppb-column">
                                <div class="count-sppb-column-addons">
                                    <?php if ($enrolledTrainingCount !==0) { ?>
                                    <a href="#my-enrolled-training">
                                        <div id="count-sppb-addon-wrapper" class="animated-sppb-addon-wrapper">
                                            <div id="" class="clearfix animated-cover">
                                                <div
                                                    class="count-sppb-addon count-sppb-addon-animated-number count-sppb-text-left  animated-number-position-top">
                                                    <div class="count-sppb-addon-content">
                                                        <div class="count-sppb-animated-number"
                                                            id="enrolledTrainingCount">
                                                            <?php echo  $enrolledTrainingCount;?>
                                                        </div>
                                                        <div class="count-sppb-animated-number-title">
                                                            <?php echo Text::_('MOD_CUSTOM_DASHBOARD_ENROLLED_TRAININGS');?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div id="count-sppb-addon-wrapper" class="image-sppb-addon-wrapper">
                                            <div id="" class="clearfix image-cover-div">
                                                <div
                                                    class="count-sppb-addon count-sppb-addon-single-image count-sppb-text-left stat-img">
                                                    <div class="count-sppb-addon-content">
                                                        <div class="count-sppb-addon-single-image-container"><img
                                                                class="count-sppb-img-responsive"
                                                                src="images/enrolled-training.png" alt="Image" title=""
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
                                                    <div class="count-sppb-animated-number" id="enrolledTrainingCount">
                                                        <?php echo  $enrolledTrainingCount;?>
                                                    </div>
                                                    <div class="count-sppb-animated-number-title">
                                                        <?php echo Text::_('MOD_CUSTOM_DASHBOARD_ENROLLED_TRAININGS');?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div id="count-sppb-addon-wrapper" class="image-sppb-addon-wrapper">
                                        <div id="" class="clearfix image-cover-div">
                                            <div
                                                class="count-sppb-addon count-sppb-addon-single-image count-sppb-text-left stat-img">
                                                <div class="count-sppb-addon-content">
                                                    <div class="count-sppb-addon-single-image-container"><img
                                                            class="count-sppb-img-responsive"
                                                            src="images/enrolled-training.png" alt="Image" title=""
                                                            loading="lazy"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 col-sm-6 col-xs-12 px-0 mb-30" id="">
                            <div id="" class="count-sppb-column">
                                <div class="count-sppb-column-addons">
                                    <?php if ($onlineTrainingCount !==0) { ?>
                                    <a href="#my-ongoing-training">
                                        <div id="count-sppb-addon-wrapper" class="animated-sppb-addon-wrapper">
                                            <div id="" class="clearfix animated-cover">
                                                <div
                                                    class="count-sppb-addon count-sppb-addon-animated-number count-sppb-text-left  animated-number-position-top">
                                                    <div class="count-sppb-addon-content">
                                                        <div class="count-sppb-animated-number"
                                                            id="onlineTrainingCount"><?php echo  $onlineTrainingCount;?>
                                                        </div>
                                                        <div class="count-sppb-animated-number-title">
                                                            <?php echo Text::_('MOD_CUSTOM_DASHBOARD_ONLINE_TRAININGS');?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div id="count-sppb-addon-wrapper" class="image-sppb-addon-wrapper">
                                            <div id="" class="clearfix image-cover-div">
                                                <div
                                                    class="count-sppb-addon count-sppb-addon-single-image count-sppb-text-left stat-img">
                                                    <div class="count-sppb-addon-content">
                                                        <div class="count-sppb-addon-single-image-container"><img
                                                                class="count-sppb-img-responsive"
                                                                src="images/completd-training.png" alt="Image" title=""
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
                                                    <div class="count-sppb-animated-number" id="onlineTrainingCount">
                                                        <?php echo  $onlineTrainingCount;?>
                                                    </div>
                                                    <div class="count-sppb-animated-number-title">
                                                        <?php echo Text::_('MOD_CUSTOM_DASHBOARD_ONLINE_TRAININGS');?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div id="count-sppb-addon-wrapper" class="image-sppb-addon-wrapper">
                                        <div id="" class="clearfix image-cover-div">
                                            <div
                                                class="count-sppb-addon count-sppb-addon-single-image count-sppb-text-left stat-img">
                                                <div class="count-sppb-addon-content">
                                                    <div class="count-sppb-addon-single-image-container"><img
                                                            class="count-sppb-img-responsive"
                                                            src="images/completd-training.png" alt="Image" title=""
                                                            loading="lazy"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php } ?>

                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 col-sm-6 col-xs-12 px-0 mb-30" id="">
                            <div id="" class="count-sppb-column">
                                <div class="count-sppb-column-addons">
                                    <?php if ($completedTrainingCount !==0) { ?>
                                    <a href="#my-completed-training">
                                        <div id="count-sppb-addon-wrapper" class="animated-sppb-addon-wrapper">
                                            <div id="" class="clearfix animated-cover">
                                                <div
                                                    class="count-sppb-addon count-sppb-addon-animated-number count-sppb-text-left  animated-number-position-top">
                                                    <div class="count-sppb-addon-content">
                                                        <div class="count-sppb-animated-number"
                                                            id="completedTrainingCount">
                                                            <?php echo  $completedTrainingCount;?>
                                                        </div>
                                                        <div class="count-sppb-animated-number-title">
                                                            <?php echo Text::_('MOD_CUSTOM_DASHBOARD_COMPLETED_TRAININGS');?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div id="count-sppb-addon-wrapper" class="image-sppb-addon-wrapper">
                                            <div id="" class="clearfix image-cover-div">
                                                <div
                                                    class="count-sppb-addon count-sppb-addon-single-image count-sppb-text-left stat-img">
                                                    <div class="count-sppb-addon-content">
                                                        <div class="count-sppb-addon-single-image-container"><img
                                                                class="count-sppb-img-responsive"
                                                                src="images/upcoming-traing.png" alt="Image" title=""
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
                                                    <div class="count-sppb-animated-number" id="completedTrainingCount">
                                                        <?php echo  $completedTrainingCount;?>
                                                    </div>
                                                    <div class="count-sppb-animated-number-title">
                                                        <?php echo Text::_('MOD_CUSTOM_DASHBOARD_COMPLETED_TRAININGS');?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div id="count-sppb-addon-wrapper" class="image-sppb-addon-wrapper">
                                        <div id="" class="clearfix image-cover-div">
                                            <div
                                                class="count-sppb-addon count-sppb-addon-single-image count-sppb-text-left stat-img">
                                                <div class="count-sppb-addon-content">
                                                    <div class="count-sppb-addon-single-image-container"><img
                                                            class="count-sppb-img-responsive"
                                                            src="images/upcoming-traing.png" alt="Image" title=""
                                                            loading="lazy"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 col-sm-6 col-xs-12 px-0 mb-30" id="">
                            <div id="" class="count-sppb-column">
                                <div class="count-sppb-column-addons">
                                    <?php if ($upComingTrainingCount !==0) { ?>
                                    <a href="#my-upcoming-classroom-training">
                                        <div id="count-sppb-addon-wrapper" class="animated-sppb-addon-wrapper">
                                            <div id="" class="clearfix animated-cover">
                                                <div
                                                    class="count-sppb-addon count-sppb-addon-animated-number count-sppb-text-left  animated-number-position-top">
                                                    <div class="count-sppb-addon-content">
                                                        <div class="count-sppb-animated-number"
                                                            id="upComingTrainingCount">
                                                            <?php echo  $upComingTrainingCount;?>
                                                        </div>
                                                        <div class="count-sppb-animated-number-title">
                                                            <?php echo Text::_('MOD_CUSTOM_DASHBOARD_UPCOMING_TRAININGS');?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div id="count-sppb-addon-wrapper" class="image-sppb-addon-wrapper">
                                            <div id="" class="clearfix image-cover-div">
                                                <div
                                                    class="count-sppb-addon count-sppb-addon-single-image count-sppb-text-left stat-img">
                                                    <div class="count-sppb-addon-content">
                                                        <div class="count-sppb-addon-single-image-container"><img
                                                                class="count-sppb-img-responsive"
                                                                src="images/ongoing-training.png" alt="Image" title=""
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
                                                    <div class="count-sppb-animated-number" id="upComingTrainingCount">
                                                        <?php echo  $upComingTrainingCount;?>
                                                    </div>
                                                    <div class="count-sppb-animated-number-title">
                                                        <?php echo Text::_('MOD_CUSTOM_DASHBOARD_UPCOMING_TRAININGS');?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div id="count-sppb-addon-wrapper" class="image-sppb-addon-wrapper">
                                        <div id="" class="clearfix image-cover-div">
                                            <div
                                                class="count-sppb-addon count-sppb-addon-single-image count-sppb-text-left stat-img">
                                                <div class="count-sppb-addon-content">
                                                    <div class="count-sppb-addon-single-image-container"><img
                                                            class="count-sppb-img-responsive"
                                                            src="images/ongoing-training.png" alt="Image" title=""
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
                <div class="col-md-6 col-sm-12 col-xs-12 mb-20">
                    <div><h3 class="heading">E-learning Courses</h3></div>
                    <div class="row mx-0 count-cover">
                        <div class="col-md-6 col-sm-6 col-xs-12 px-0 mb-30" id="">
                            <div id="" class="count-sppb-column">
                                <div class="count-sppb-column-addons">
                                    <?php if ($enrolledCoursesCount !==0) { ?>
                                    <a href="#my-ongoing-courses">
                                        <div id="count-sppb-addon-wrapper" class="animated-sppb-addon-wrapper">
                                            <div id="" class="clearfix animated-cover">
                                                <div
                                                    class="count-sppb-addon count-sppb-addon-animated-number count-sppb-text-left  animated-number-position-top">
                                                    <div class="count-sppb-addon-content">
                                                        <div class="count-sppb-animated-number"
                                                            id="enrolledTrainingCount">
                                                            <?php echo  $enrolledCoursesCount;?>
                                                        </div>
                                                        <div class="count-sppb-animated-number-title">
                                                            <?php echo Text::_('MOD_CUSTOM_DASHBOARD_ENROLLED_COURSES');?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div id="count-sppb-addon-wrapper" class="image-sppb-addon-wrapper">
                                            <div id="" class="clearfix image-cover-div">
                                                <div
                                                    class="count-sppb-addon count-sppb-addon-single-image count-sppb-text-left stat-img">
                                                    <div class="count-sppb-addon-content">
                                                        <div class="count-sppb-addon-single-image-container"><img
                                                                class="count-sppb-img-responsive"
                                                                src="images/enrolled-training.png" alt="Image" title=""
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
                                                    <div class="count-sppb-animated-number" id="enrolledTrainingCount">
                                                        <?php echo  $enrolledCoursesCount;?>
                                                    </div>
                                                    <div class="count-sppb-animated-number-title">
                                                        <?php echo Text::_('MOD_CUSTOM_DASHBOARD_ENROLLED_TRAININGS');?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div id="count-sppb-addon-wrapper" class="image-sppb-addon-wrapper">
                                        <div id="" class="clearfix image-cover-div">
                                            <div
                                                class="count-sppb-addon count-sppb-addon-single-image count-sppb-text-left stat-img">
                                                <div class="count-sppb-addon-content">
                                                    <div class="count-sppb-addon-single-image-container"><img
                                                            class="count-sppb-img-responsive"
                                                            src="images/enrolled-training.png" alt="Image" title=""
                                                            loading="lazy"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 col-sm-6 col-xs-12 px-0 mb-30" id="">
                            <div id="" class="count-sppb-column">
                                <div class="count-sppb-column-addons">
                                    <?php if ($completedCoursesCount !==0) { ?>
                                    <a href="#my-completed-elearning-courses">
                                        <div id="count-sppb-addon-wrapper" class="animated-sppb-addon-wrapper">
                                            <div id="" class="clearfix animated-cover">
                                                <div
                                                    class="count-sppb-addon count-sppb-addon-animated-number count-sppb-text-left  animated-number-position-top">
                                                    <div class="count-sppb-addon-content">
                                                        <div class="count-sppb-animated-number"
                                                            id="completedTrainingCount">
                                                            <?php echo  $completedCoursesCount;?>
                                                        </div>
                                                        <div class="count-sppb-animated-number-title">
                                                            <?php echo Text::_('MOD_CUSTOM_DASHBOARD_COMPLETED_COURSES');?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div id="count-sppb-addon-wrapper" class="image-sppb-addon-wrapper">
                                            <div id="" class="clearfix image-cover-div">
                                                <div
                                                    class="count-sppb-addon count-sppb-addon-single-image count-sppb-text-left stat-img">
                                                    <div class="count-sppb-addon-content">
                                                        <div class="count-sppb-addon-single-image-container"><img
                                                                class="count-sppb-img-responsive"
                                                                src="images/upcoming-traing.png" alt="Image" title=""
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
                                                    <div class="count-sppb-animated-number" id="completedTrainingCount">
                                                        <?php echo  $completedCoursesCount;?>
                                                    </div>
                                                    <div class="count-sppb-animated-number-title">
                                                        <?php echo Text::_('MOD_CUSTOM_DASHBOARD_COMPLETED_COURSES');?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div id="count-sppb-addon-wrapper" class="image-sppb-addon-wrapper">
                                        <div id="" class="clearfix image-cover-div">
                                            <div
                                                class="count-sppb-addon count-sppb-addon-single-image count-sppb-text-left stat-img">
                                                <div class="count-sppb-addon-content">
                                                    <div class="count-sppb-addon-single-image-container"><img
                                                            class="count-sppb-img-responsive"
                                                            src="images/upcoming-traing.png" alt="Image" title=""
                                                            loading="lazy"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <?php } ?>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 col-sm-6 col-xs-12 px-0 mb-30" id="">
                            <div id="" class="count-sppb-column">
                                <div class="count-sppb-column-addons">
                                    <?php if ($totalCoursesCount !==0) { ?>
                                    <a href="#my-elearning-courses">
                                        <div id="count-sppb-addon-wrapper" class="animated-sppb-addon-wrapper">
                                            <div id="" class="clearfix animated-cover">
                                                <div
                                                    class="count-sppb-addon count-sppb-addon-animated-number count-sppb-text-left  animated-number-position-top">
                                                    <div class="count-sppb-addon-content">
                                                        <div class="count-sppb-animated-number"
                                                            id="upComingTrainingCount">
                                                            <?php echo  $totalCoursesCount;?>
                                                        </div>
                                                        <div class="count-sppb-animated-number-title">
                                                            <?php echo Text::_('MOD_CUSTOM_DASHBOARD_TOTAL_COURSES');?>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                        <div id="count-sppb-addon-wrapper" class="image-sppb-addon-wrapper">
                                            <div id="" class="clearfix image-cover-div">
                                                <div
                                                    class="count-sppb-addon count-sppb-addon-single-image count-sppb-text-left stat-img">
                                                    <div class="count-sppb-addon-content">
                                                        <div class="count-sppb-addon-single-image-container"><img
                                                                class="count-sppb-img-responsive"
                                                                src="images/ongoing-training.png" alt="Image" title=""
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
                                                    <div class="count-sppb-animated-number" id="upComingTrainingCount">
                                                        <?php echo  $totalCoursesCount;?>
                                                    </div>
                                                    <div class="count-sppb-animated-number-title">
                                                        <?php echo Text::_('MOD_CUSTOM_DASHBOARD_TOTAL_COURSES');?>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    <div id="count-sppb-addon-wrapper" class="image-sppb-addon-wrapper">
                                        <div id="" class="clearfix image-cover-div">
                                            <div
                                                class="count-sppb-addon count-sppb-addon-single-image count-sppb-text-left stat-img">
                                                <div class="count-sppb-addon-content">
                                                    <div class="count-sppb-addon-single-image-container"><img
                                                            class="count-sppb-img-responsive"
                                                            src="images/ongoing-training.png" alt="Image" title=""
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
    </div>
</div>
<?php 
//}?>
<!-- <script>
jQuery('.count-sppb-animated-number').each(function() {
    jQuery(this).prop('Counter', 0).animate({
        Counter: jQuery(this).text()
    }, {
        duration: 1000,
        easing: 'swing',
        step: function(now) {
            jQuery(this).text(Math.ceil(now));
        }
    });
})
</script> -->