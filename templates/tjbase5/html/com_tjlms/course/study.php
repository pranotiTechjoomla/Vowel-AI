<?php
/**
 * @package     Shika
 * @subpackage  com_tjlms
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Layout\FileLayout;
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

HTMLHelper::_('bootstrap.tooltip');
HTMLHelper::_('bootstrap.renderModal', 'a.tjmodal');
HTMLHelper::_('jquery.token');

$app          = Factory::getApplication();
$document     = Factory::getDocument();
$renderer     = $document->loadRenderer('module');
$currency     = $this->tjlmsparams->get('currency', '', 'STRING');
$allowCreator = $this->tjlmsparams->get('allow_creator', 0, 'INT');
$course       = $this->item;
$showbuy      = $planExpire = 1;
$renew        = 0;
$user         = Factory::getUser();
$fieldsets = $this->form->getFieldsets();

BaseDatabaseModel::addIncludePath(JPATH_SITE . '/components/com_jlike/models');
$jlikemodel    = BaseDatabaseModel::getInstance('jlike_Likes', 'JlikeModel', array('ignore_request' => true));
$commentsCount = $jlikemodel->getCommentsCount($course->id, 'com_tjlms.course', '0', '');

if (is_array($commentsCount))
{
	$commentsCount = $commentsCount[0];
}
?>

<!--

	$enrolment_pending	= 0;
	if(!empty($this->course_info))
	{
		$course 			= $this->course_info;
	}
	$document			= JFactory::getDocument();
	$renderer			= $document->loadRenderer('module');
	$currency 			= $this->tjlmsparams->get('currency', '', 'STRING');
	$showbuy			= $planExpire = 1;
	$renew				= 0;
	$app = JFactory::getApplication('site');
	$componentParams = $app->getParams('com_tjlms');
	$notify_user_enroll = $componentParams->get('after_course_Enrol', 1);
	$link = 'index.php?option=com_tjlms&view=course&id=' . $this->course_id;
	$itemId = $this->tjlmsFrontendHelper->getitemid($link);
	$link = $link . '&Itemid=' . $itemId;
	$rUrl = base64_encode($link);

	$fieldsets = $this->form->getFieldsets();
-->


<script>
	var openModuleId = "<?php echo $this->openModuleId;?>"
	var courseData = '<?php echo json_encode($this->eCtrackingData);?>';
	tjlms.course.init(openModuleId, courseData);

	jQuery(document).ready(function() {
		jQuery('button').attr('disabled','disabled');
		jQuery('a').addClass('inactiveLink');

		if(jQuery(window).width() < 767)
		{
		//	jQuery('.enrollHtml').insertBefore( ".tjlms_course_toc" );
		}
      
      	jQuery(".sidebar-module_inner nav ul li a").click(function () {
		    jQuery(this).removeClass("active");
		    jQuery(this).addClass("active");
		});
      
	});

	jQuery(window).on('load',function() {
		jQuery('a').removeClass('inactiveLink');
		jQuery('button').removeAttr('disabled','disabled');
	});

</script>

<div itemscope itemtype="https://schema.org/Course">
	<div id="banner" class="tjbase5-banner">
		<div class="tjmasshead" style="background-image: url('images/banner.jpg')">
			<div class="tjlms-course-header">
				<div class="container">			
					<!--Course message and desc -->
					<div class="hide">
						<?php
							echo $this->loadTemplate('message');
						?>
					</div>
					<!--Course message and desc ends -->
					<div class="row-fluid">
						<?php echo $this->loadTemplate('header'); ?>
					</div>
					<div class="row-fluid subscription-alerts">
						<div class="col-xs-12 width-auto">
						<?php
						//~ if (!empty($courseblocksClass))
						//~ {
							?>
							<div class="<?php echo $courseblocksClass; ?>">
							<?php

								//~ if ($this->item->allowEnroll)
								//~ {
									//~ $courseData = array();
									//~ $courseData['id'] = $this->item->id;
									//~ $courseData['title'] = $this->item->title;
									//~ echo LayoutHelper::render('course.enroll', $courseData);
								//~ }

								//echo $this->loadTemplate('setgoal');

								if (($this->item->type == 1 && !$allowCreator) || ($this->item->type == 1 && $allowCreator && $course->created_by != $user->id))
								{
									//echo $this->loadTemplate('subplans');
								}
								?>
							</div>
							
								<div class="mt-20 course-plans">
									<div class="row">

									<?php
									if (($this->item->type == 1 && !$allowCreator) || ($this->item->type == 1 && $allowCreator && $course->created_by != $user->id))
									{
										$courseDataBuy             = array();
										$courseDataBuy['id']       = $this->item->id;
										$courseDataBuy['allowBuy'] = $this->item->allowBuy;
										//echo LayoutHelper::render('course.buy', $courseDataBuy);
										echo $this->loadTemplate('subplans');
									}
									elseif(($this->item->allowEnroll && !$allowCreator) || ($this->item->allowEnroll && $allowCreator && $course->created_by != $user->id))
									{
										$courseDataEnroll          = array();
										$courseDataEnroll['id']    = $this->item->id;
										$courseDataEnroll['title'] = $this->item->title;
										$courseDataEnroll['jlikeresult'] = $jlikeresult[0];
										echo LayoutHelper::render('course.enroll', $courseDataEnroll);
									}

									if (($this->item->userOrder->status == "C" || $this->item->userEnrollment->id) && !empty($this->item->toc))
									{
										echo $this->loadTemplate('resume');

									}
									?>
									</div>
								</div>



							<?php
						//}	?>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>

	<div id="com_tjlms_course_content" class="com_tjlms_content com_tjlms_course_content">
		<!-- Course details -->
		<div class="row-fluid custom-toc d-flex">
			
			
			<?php
				$renderer = $document->loadRenderer('module');
				$modules  = ModuleHelper::getModules('tjlms_course_blocks');
				$attribs  = array();

				if ($modules)
				{
					ob_start();

					foreach ($modules as $module)
					{
						$attribs['style'] = 'xhtml';
						$course_blocksHTML .= $renderer->render($module, $attribs);
					}

					ob_get_clean();

					$courseMainClass   = 'col-xs-12 col-sm-12';
					$courseblocksClass = '';

					if (!empty($course_blocksHTML))
					{
						$courseMainClass .= " col-md-9 col-lg-9 course-body";
						$courseblocksClass = ' col-xs-12 col-sm-12 col-md-3 col-lg-3 sidebar-module';
					}
				}
			?>

			<!--Get the left panel - modules one-->
			<div class="<?php echo $courseblocksClass; ?>">
				<div class="sidebar-module_inner">
				<!-- Nav tabs -->
				<nav>
				  <ul>
					<li><a href="#1">Overview</a></li>
					<li><a href="#2">Chapters</a></li>

					<?php
					foreach ($fieldsets as $group => $fieldset)
					{
						$tempArray = array();
						$fields = $this->form->getFieldset($group);
						$tempArray = $fields;
						reset($tempArray);
						$first_key = key($tempArray);

						if ($fields[$first_key]->value)
						{
						?>
							<li><a href="#course-custom-<?php echo $group; ?>"><?php echo $fieldset->label;?></a></li>
						<?php
						}
					}
					?>
				  </ul>
				</nav>

				<?php if (!empty($courseblocksClass))
				{ ?>

				<?php	if (isset($this->remainingPlan['unlimited_plan']) && $this->remainingPlan['unlimited_plan'] == 1)
						{	?>
							<div class="center alert alert-success"><?php echo $this->sub_msg;?></div>
				<?php	}else
						{
							if ($this->checkifuserenroled == 1)
							{
								$user_authorised_enroll = 0;
								$user_authorised_enroll = JFactory::getUser()->authorise('core.enroll','com_tjlms.course.'.$this->course_id);

								$trackingHelper = new TjlmsCoursesHelper;
								$courseProgress = $trackingHelper->getCourseProgress($this->course_id, $this->oluser_id);

								// Check if your has completed the course
								if($courseProgress["completionPercent"] != 100 && $this->oluser_id && !empty($user_authorised_enroll))
								{
									
									JPluginHelper::importPlugin('content');
									$result =Factory::getApplication()->triggerEvent('showSetGoalBtn',array('com_tjlms.course',$this->course_id,$this->course_info->title));
									if(!empty($result))
									{
										echo $result[0];
									}
								}
							}

							?>
				<?php	}	?>
						<!--Render all modules here-->
						<?php
							echo $course_blocksHTML;
						?>
				<?php
				}	?>
				</div>
			</div>

			<div class="vl">
			</div>
			<div class="<?php echo $courseMainClass; ?>">
				<!--Course image and desc -->

				<?php
					//echo $this->loadTemplate('header');
				?>
				<!--Course image and desc ends -->

				<!--Course additional field block -->
				<?php
					/*if ($this->extraData) :
						echo $this->loadTemplate('extrafields');
					endif;*/
				?>
				<!--Course additional field block ends-->

				<div class="sections">
					<!--Higlights TOC-->
					<section id="1" class="mb-30">
						<h4 class="mb-30">About the Course</h4>

						<?php
						if ($course->description)
						{
							echo $this->tjlmshelperObj->html_substr($course->description, 0);
						}
						else
						{
							echo $this->tjlmshelperObj->html_substr($course->short_desc, 0);
						}
						?>
					</section>
					<!--Higlights ends-->

					<!--course TOC-->
					<section id="2">
						<h4 class="mb-30 pt-15">Chapters</h4>
						<div id="tjlms_course_toc" class="row-fluid tjlms_course_toc">
							<?php
								echo $this->loadTemplate('toc');
							?>
						</div>
					</section>
					<!--course TOC ends-->

					<!--Print all Field data Group wise -->

					<?php
					foreach ($fieldsets as $group => $fieldset)
					{
						$tempArray = array();
						$fields = $this->form->getFieldset($group);
						$tempArray = $fields;
						reset($tempArray);
						$first_key = key($tempArray);

						if (count($fields))
						{
						?>
						<section id="course-custom-<?php echo $group; ?>" class="course-custom-<?php echo $group; ?>">
							<div class="row">
								<div class="col-xs-12 course-content">
									<h4 class="mb-30">
										<?php if ($fields[$first_key]->value)
										{
											echo $fieldset->label;
										} ?>
									</h4>
									<?php

										if (isset($fieldset->description) && trim($fieldset->description))
										{
											?>
											<?php //echo $this->escape(JText::_($fieldset->description)); ?>
											<?php } ?>
												<?php

										foreach ($fields as $field)
										{
											if (! $field->hidden && $field->type !== 'Spacer' && isset($this->customFields[$field->fieldname]->params))
											{
													// issue https://github.com/joomla/joomla-cms/issues/23212
													$layout = $this->customFields[$field->fieldname]->params->get('layout', 'render');
													echo FieldsHelper::render('com_tjlms.course', 'field.' . $layout, array('field' => $this->customFields[$field->fieldname]));
											}
										}
										?>
								</div>
							</div>
						</section>
						<?php
						}
					}
					?>


					<section id="6">
					<!--Course additional field block -->
					<?php
						if ($this->extraData) :
							echo $this->loadTemplate('extrafields');
						endif;
					?>
					<!--Course additional field block ends-->
					</section>

					<?php if (!empty($this->onAftercourseContent))
					{
						?>
						<hr class="hr hr-condensed">
						<div class="courseComment">
							<?php
							//	echo $this->onAftercourseContent;
							?>
						</div>
						<hr class="hidden visible-xs visible-sm">
					<?php
					}
					?>
				</div>
			</div><!--span8 rightdiv_class ends-->


		</div>
	</div>
</div>
</div>
<script type="text/javascript">
                  
    jQuery(document).ready(function () {
		if (window.location.hash != '')
		{
			setTimeout(function(){
				jQuery('html, body').animate({
				    scrollTop: jQuery(window.location.hash).offset().top - 200
				}, 200);
			}, 500);
		}
                      
        jQuery(".sidebar-module_inner nav ul li a").click(function () {
		    jQuery('a').removeClass("active");
		    jQuery(this).addClass("active");
		});
	});

	jQuery(window).on('scroll',function(e) {
	var headerHeight = jQuery('#header').outerHeight();
	var bannerHeight = jQuery('#banner').outerHeight();
	var bannerHeightCal = bannerHeight/2;
	var bodyscroll = bannerHeightCal + headerHeight;
	var sections = jQuery('.sections section');
	var scrolledHeight = jQuery(window).scrollTop();

	if(scrolledHeight > bodyscroll){
		jQuery('#header').addClass('header-fix');
		jQuery('.tjmasshead').addClass('height-shrink');
		if(jQuery('.tjmasshead.height-shrink')) {
			jQuery('.sidebar-module_inner').addClass('fixed');
			//~ jQuery('.custom-toc').addClass('fixed-positions');
		}
	} else {
		jQuery('#header').removeClass('header-fix');
		jQuery('.tjmasshead').removeClass('height-shrink fixed');
		jQuery('.sidebar-module_inner').removeClass('fixed');
		//~ jQuery('.custom-toc').removeClass('fixed-positions');
	   }
	});

	jQuery('.sidebar-module nav').find('a').on('click', function (e) {
		 var scrolledHeight = jQuery(window).scrollTop();
		 var el = jQuery(this);
		 var id = el.attr('href');
		  console.log(scrolledHeight);
		  //~ console.log(jQuery(id).offset().top);
		 jQuery('html, body').animate({
			scrollTop: jQuery(id).offset().top - 150
		 }, 100);
	});
</script>
<style>
	html {
		scroll-behavior: smooth;
	}
</style>
