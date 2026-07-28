<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  mod_version
 *
 * @copyright   Copyright (C) 2005 - 2016 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Router\Route;
use Joomla\CMS\HTML\HTMLHelper;

HTMLHelper::_('jquery.framework');

$searchQuery = Factory::getApplication()->input->get('search_query', '', 'string');
$addiotnalKeywords = Factory::getApplication()->input->get('additional_keywords', '', 'string');
$courseTitle = Factory::getApplication()->input->get('course_title', '', 'string');
$courseDescription = Factory::getApplication()->input->get('course_description', '', 'string');
$date = Factory::getApplication()->input->get('date', '', 'date');
$levelOption = Factory::getApplication()->input->get('level_option', '', 'string');
$videoDurationOption = Factory::getApplication()->input->get('video_duration', '', 'string');
$courseCatId = Factory::getApplication()->input->get('course_category_id', '', 'string');
$courseId = Factory::getApplication()->input->get('course_id', 0, 'int');
$courseTitle = Factory::getApplication()->input->get('course_title', '', 'string');

HTMLHelper::script('administrator/components/com_tjlms/assets/js/tjlms_admin.js');

$courseLink = Route::_('index.php?option=com_tjlms&&view=course&layout=edit&id=' . $courseId, false);
$enrollmentListLink = Route::_('index.php?option=com_tjlms&view=manageenrollments', false);
$enrollmentLink = Uri::root() . 'administrator/index.php?option=com_tjlms&view=enrolment&tmpl=component&selectedcourse[]=' . $courseId;

?>

<?php if(!empty($courseId)) : ?>
    <div class="row mt-10 mb-10 ">
        <div class="col-sm-12 lesson-border sucess-box-shadow">
           <h3 class="text-success"> <span class="icon icon-ok"></span> &nbsp; You have created the course "<?php echo $courseTitle; ?>" successfully with the selected YouTube videos</h3> 
           <hr>
           <h4 class="mt-10 text-bold">View your course <a href="<?php echo $courseLink; ?>">here</a></h4> 
           <hr>
           <!-- <h4 class="mt-10 text-bold">To enroll users to this course <a onclick="opentjlmsSqueezeBox1('<?php echo $enrollmentLink; ?>')">click here</a></h4> -->
           <h4 class="mt-10 text-bold">To enroll users to this course <a href="<?php echo $enrollmentListLink; ?>">click here</a></h4>
       </div>
       </div>
<?php else : ?>

<form action="<?php echo URI::current(); ?>" method="get" class="form-filter topspace">
	<div class="row">
	<div class="col-sm-12 title">
		<h3>YouTube Course Curation</h3>
		</div>
		</div>
    <div class="">
		
        <div class="youtube-filter btn-wrapper row module-border" >
			 <div class="col-sm-12 subtitle">
				 <h5>Step 1: Enter Course Info</h5>
			</div>
            <div class="mt-5 col-sm-4 ml-0">
                <label class="mb-10 fw-200 ml-5">Course Title <span style="color: red;">*</span></label>
                <input type="text" class="form-control" name="course_title" placeholder="Course Title" value="<?php echo $courseTitle; ?>" required>
            </div>
            <div class="mt-5 col-sm-4">
                <label class="mb-10 fw-200 ml-5">Course description <span style="color: red;">*</span></label>
                <textarea class="form-control" name="course_description" placeholder="Course description" rows="2" cols="50" required><?php echo $courseDescription; ?></textarea>
				</div> 
            <div class="mt-5 col-sm-4">
                <label class="mb-10 fw-200 ml-5">Course Categories <span style="color: red;">*</span></label>
                <select class="form-select" name="course_category_id" required>
                    <option value="">Select a Category</option>
                    <?php
                    $categories = ModYoutubeSearchHelper::getCategoriesList();
                    foreach ($categories as $category) {
                        $selected = ($courseCatId == $category->id) ? 'selected' : '';
                        echo '<option value="' . $category->id . '" ' . $selected . '>' . $category->title . '</option>';
                    }
                    ?>
                </select>
            </div>
        </div>
    </div>

    <div id="youtubeSearchForm " class="mt-10">
        <div class="row module-border">
            <div class="youtube-filter btn-wrapper  " >
				
				<div class=" col-sm-12 subtitle">
					<h5>Step 2 : Search in YouTube </h5>
			</div>
			 <div class="row">
                <div class="mt-5 col-sm-4 ml-0">
                    <label class="mb-10 fw-200 ml-5">Enter Search Words <span style="color: red;">*</span></label>
                    <input type="text" class="form-control" name="search_query" placeholder="Search YouTube Videos" value="<?php echo $searchQuery; ?>" required>
                </div> 
                <div class="mt-5 col-sm-4">     
                    <label class="mb-10 fw-200 ml-5">Additional keywords</label>
                    <input type="text" class="form-control" name="additional_keywords" placeholder="Additional keywords" value="<?php echo $additionalKeywords; ?>">
                </div>
				</div>
				<div class="row mt-10">
                <div class="mt-5 col-sm-4">
                    <label class="mb-10 fw-200 ml-5">Published after date</label>
                    <input type="date" class="form-control" name="date" placeholder="Published After Date" value="<?php echo $date; ?>">
                </div>
                <div class="mt-5 col-sm-4">
                    <label class="mb-10 fw-200 ml-5">Level</label>
                    <select class="form-select form-select-lg level-width" name="level_option"> <!-- Added name attribute -->
                        <option value="Beginners" <?php echo ($levelOption === 'Beginners') ? 'selected' : ''; ?>>Beginners</option>
                        <option value="Intermediate" <?php echo ($levelOption === 'Intermediate') ? 'selected' : ''; ?>>Intermediate</option>
                        <option value="Experts" <?php echo ($levelOption === 'Experts') ? 'selected' : ''; ?>>Experts</option>
                    </select>
                </div>
                <div class="mt-5 col-sm-4 ml-0">
                    <label class="mb-10 fw-200 ml-5">Video Duration</label>
                    <select class="form-select form-select-lg" name="video_duration"> <!-- Added name attribute -->
                        <option value="any" <?php echo ($videoDurationOption === 'any') ? 'selected' : ''; ?>>Any</option>
                        <option value="long" <?php echo ($videoDurationOption === 'long') ? 'selected' : ''; ?>>Long</option>
                        <option value="medium" <?php echo ($videoDurationOption === 'medium') ? 'selected' : ''; ?>>Medium</option>
                        <option value="short" <?php echo ($videoDurationOption === 'short') ? 'selected' : ''; ?>>Short</option>
                    </select>
                </div>
				</div>
				<div class="row">
                <div class=" col-sm-3 ">
                    <button class="submitButton btn btn-primary mt-10 mr-5 rounded-pill" type="submit">Search</button> 
                    <button class="clearButton btn btn-secondary mt-10 rounded-pill" type="reset">Clear</button>
                </div>
				</div>
            </div>
        </div>
    </div>
</form>


<?php if (!empty($videos)): ?>
    <form action="<?php echo Route::_('index.php?option=com_tjlms&task=course.save'); ?>" method="post" enctype="multipart/form-data" name="adminForm" class="form-validate form-videos">
        <?php echo HTMLHelper::_('form.token'); ?>
        <div class="row-fluid">
			<div class="span9 module-border" style="margin-left: -10px;">
            <div class="video-grid row">
                <?php foreach ($videos as $video): ?>
                
                        <div class="video mt-10 span4 lesson-border">
                            <h5 class="lesson-title">  <?php echo $video->snippet->title; ?></h5>
                            <h5 class="lesson-description"><?php echo $video->snippet->description; ?></h5>
                            <label class="text-bold">
                            Add to selected list &nbsp <input type="checkbox" class="lesson-check" value="<?php echo $video->id->videoId; ?>">
                            </label>
                            <iframe src="https://www.youtube.com/embed/<?php echo $video->id->videoId; ?>" frameborder="0" allowfullscreen class="video_iframe"></iframe>
                                <div class="lesson-forn-group">
                            <label class="text-bold pr-5"> Title: </label>
                            <input type="text" class="lesson-title-input" id="jform_lesson_title_<?php echo $video->id->videoId; ?>" value="<?php echo $video->snippet->title; ?>" disabled >
                        </div>
                        </div>
                
                <?php endforeach; ?>
            </div>
        </div>
        <div class="span3 module-border selected-video selected-video-border">
            <h4>Selected Videos</h4>
            <div id="selectedVideos"></div>
            <input type="hidden" name="jform[selected_videos][]" id="selected_video_ids" value="">
            <input type="hidden" name="jform[lesson_title][]" id="selected_lesson_titles" value="">
			<div class="text-center"><button class="submitButton btn btn-primary mt-10  rounded-pill" id="createCourseButton" type="submit">Create Course with Selected Videos</button></div>
            <input type="hidden" name="jform[course_title]" id="jform_course_title" value="<?php echo $courseTitle ?>" />
            <input type="hidden" name="jform[course_description]" id="jform_course_description" value="<?php echo $courseDescription ?>" />
            <input type="hidden" name="jform[course_category_id]" id="jform_course_category_id" value="<?php echo $courseCatId ?>" />
        </div>
	</div>
    </form>
<?php else: ?>
    <p>Search Result</p>
<?php endif; ?>
<?php endif; ?>

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
<script>
    jQuery(document).ready(function() {

    courseId = <?php echo $courseId; ?>;
    if(courseId)
    {
        localStorage.removeItem('selectedVideos');
    }

	jQuery('.clearButton').click(function() {
        // Clear the form fields
        jQuery('input[type="text"], textarea, select').val('');
        
        // Clear the selected videos from local storage
        selectedVideos = [];
        saveSelectedVideosToLocalStorage(selectedVideos);
        
        // Reload the page
        location.reload();
    });

    // Function to check if there are selected videos
    function hasSelectedVideos() {
        return selectedVideos.length > 0;
    }

    // Function to enable/disable the create course button based on selected videos
    function toggleCreateCourseButton() {
        var createCourseButton = jQuery('#createCourseButton');
        if (hasSelectedVideos()) {
            createCourseButton.prop('disabled', false);
        } else {
            createCourseButton.prop('disabled', true);
        }
    }

    // Function to get selected videos from local storage
    function getSelectedVideosFromLocalStorage() {
        var selectedVideosJSON = localStorage.getItem('selectedVideos');
        return selectedVideosJSON ? JSON.parse(selectedVideosJSON) : [];
    }

    // Function to save selected videos to local storage
    function saveSelectedVideosToLocalStorage(selectedVideos) {
        localStorage.setItem('selectedVideos', JSON.stringify(selectedVideos));
    }

    var selectedVideos = getSelectedVideosFromLocalStorage(); // Array to store selected videos

    // Function to update the selected videos display
    function updateSelectedVideosDisplay() {
        jQuery('#selectedVideos').empty(); // Clear existing selected videos
        selectedVideos.forEach(function(video, index) {
			var videoUrl = 'https://www.youtube.com/watch?v=' + video.id;
			var serialNumber = index + 1; // Add 1 to index to start from 1
			jQuery('#selectedVideos').append('<div class="selectedVideo" id="selectedVideo_' + video.id + '"> <p>' + serialNumber + '. <a href="' + videoUrl + '">' + video.title + '</a></p> <div class="text-right"><button class="removeButton btn rounded-pill btn-secondary mb-2" data-video-id="' + video.id + '">Remove</button></div></div>');
		});


        var selectedVideoIds = selectedVideos.map(function(video) {
                return video.id;
        });
        var selectedLessonTitles = selectedVideos.map(function(video) {
            return video.title;
        });
        jQuery('#selected_video_ids').val(selectedVideoIds.join(','));
        jQuery('#selected_lesson_titles').val(selectedLessonTitles.join(','));

        toggleCreateCourseButton();
    }

    // Initialize selected videos display
    updateSelectedVideosDisplay();
    toggleCreateCourseButton();

    jQuery('.lesson-check').change(function() {
        var videoId = jQuery(this).val();
        var lessonTitleInput = jQuery('#jform_lesson_title_' + videoId);
        var videoTitle = jQuery(this).closest('.video').find('.lesson-title').text(); // Get the video title

        if (jQuery(this).is(':checked')) {
            lessonTitleInput.prop('disabled', false).show();
            lessonTitleInput.prop('required', true);
            selectedVideos.push({ id: videoId, title: videoTitle }); // Store both video ID and title

            var selectedVideoIds = selectedVideos.map(function(video) {
                return video.id;
            });
            var selectedLessonTitles = selectedVideos.map(function(video) {
                return video.title;
            });
            jQuery('#selected_video_ids').val(selectedVideoIds.join(','));
            jQuery('#selected_lesson_titles').val(selectedLessonTitles.join(','));
        } else {
            lessonTitleInput.prop('disabled', true);
            lessonTitleInput.prop('required', false);
            var index = selectedVideos.findIndex(function(video) {
                return video.id === videoId;
            });
            if (index !== -1) {
                selectedVideos.splice(index, 1); // Remove the selected video from the array
            }
        }

        saveSelectedVideosToLocalStorage(selectedVideos); // Save selected videos to local storage
        updateSelectedVideosDisplay(); // Update the selected videos display
    });

    // Function to handle remove button click event
    jQuery(document).on('click', '.removeButton', function() {
        var videoId = jQuery(this).data('video-id');
        var index = selectedVideos.findIndex(function(video) {
            return video.id === videoId;
        });
        if (index !== -1) {
            selectedVideos.splice(index, 1); // Remove the selected video from the array
        }

        saveSelectedVideosToLocalStorage(selectedVideos); // Save selected videos to local storage
        updateSelectedVideosDisplay(); // Update the selected videos display
        jQuery('.lesson-check[value="' + videoId + '"]').prop('checked', false).trigger('change');
    });
});

</script>




<style>
    .video-grid {
        flex-wrap: wrap;
        position:  relative; 
          padding: 10px;
    }
	.youtube-filter label{
	 font-size:15px;
	 color:	#555353;	
	}
    .video {
    padding: 0 15px 0 0;
   }
    .lesson-check{
        margin: -3px 0 0!important;
    }
    .btn-wrapper input ,select{
        display: inline-block;
        margin: 0 5px 0 0;
    }
	.form-control{
       padding: 0.422rem 0.875rem!important;
	   border-radius: 0.375rem!important;
		
    }
	.form-select{
       padding: 0.422rem 2.45rem 0.422rem 0.875rem!important;
		border-radius: 0.375rem!important;
		height: 36px;
		
    }
    .span4:nth-child(4){
        margin-left: 0px;
    }
    .span4:nth-child(7){
        margin-left: 0px;
    }
    .video iframe {
        width: -webkit-fill-available;
        width: -moz-available;
   }
 
  .lesson-title{
   color: #3a87ad;
   white-space: nowrap;
   overflow: hidden;
   text-overflow: ellipsis;
  }

  .text-bold {
    font-weight: bold;
  }
  .text-right {
	text-align:right;
  }
   .text-center {
	text-align:center;
  }


  .lesson-title-input {
    margin-top: 2.5%;
    /* width: 255px; */
    /* width: 70%; */
  }

  .lesson-border{
    padding: 10px;
    border: 1px solid #dbdade;
    border-radius: 2%;
  }

  .hr {
    margin: 20px 0;
    border: 0;
    border-top: 1px solid #eeeeee;
    border-bottom: 1px solid #d4d4d4;
    }
    .sucess-box-shadow{
    box-shadow:1px 1px 2px 2px #ccc;
    }

    .lesson-forn-group{
    display: flex;
        flex-direction: row;
        align-items: center;
  }
  .lesson-forn-group input{
	width:100%;
  }
 .youtube-filter input select{
	width:100%;
  }
  .mt-btn{
    margin-top:23%
  }

  .lesson-description{
    height: 35px;
    color: #808080;
    overflow: hidden;
    display: -webkit-box;
    -webkit-line-clamp: 2; /* Number of lines to show */
    -webkit-box-orient: vertical;
    text-overflow: ellipsis;
  }

 .module-border {
    border: 1px solid #dbdade;
    padding: 10px;
    border-radius: 5px;
	
 }

	.mb-5{
			margin-bottom:5px;
		}
	.form-filter{
			width:98%;
		}
	.form-videos{
			width:98%;
		}
	.ml-0{
			margin-left:0px!important;
		}
	.mt-10{
			margin-top:10px!important;
		}
	.title h3{
			color:#28AAE2;
		font-size:1.125rem;
            font-weight: bold;
		}
	.subtitle h5{
			color:#636363;
		font-size: 1.071rem;
        font-weight: 500;
		}
	.btn-secondary {
    color: #fff;
    background-color: #a8aaae!important;
    border-color: #a8aaae;
	background-image: none;
	text-shadow:none;
    }
	.btn-secondary:hover {
    color: #fff;
    background-color: #a8aaae!important;
    border-color: #a8aaae;
	background-image: none;
	text-shadow:none;
    }
	.rounded-pill {
    border-radius: 0.3rem !important;
    }
	.removeButton{
			padding:2px 8px;
			font-size:12px;
		}
	.selectedVideo{
			border-bottom:1px solid #dbdade;
		    margin-bottom:10px;
		}
	input.lesson-check{
			width:20px;
			height:20px;
		}
	
	
	/* .topspace{
			margin-top:-5%;
		} */
			
	.selected-video-border {
		border: 2px solid #0BA3DC !important;
	}
h5{
    font-size:14px;
    font-weight: bold;
}
</style>