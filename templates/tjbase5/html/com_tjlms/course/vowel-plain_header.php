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
use Joomla\CMS\Layout\LayoutHelper;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

HTMLHelper::_('bootstrap.tooltip');
$document = Factory::getDocument();
$course = $this->item;
$allowCreator  = $this->tjlmsparams->get('allow_creator', 0);
$user          = Factory::getUser();
$descShown     = 0;
$shortDescChar = $this->tjlmsparams->get('pin_short_desc_char', 105);


PluginHelper::importPlugin('content');

$jlikeresult = Factory::getApplication()->triggerEvent('OnAftercourseTitle', array('com_tjlms.course', $this->course_id, $course->title));

BaseDatabaseModel::addIncludePath(JPATH_SITE . '/components/com_tjlms/models', 'TjlmsModel');
$model = BaseDatabaseModel::getInstance('course', 'TjlmsModel', array('ignore_request' => true));
$creatorInfo = $model->getCreatedInfo($course->created_by);
?>
<div class="tjlms-plain-header">
	<div class="course">
		<div class="row course_inner">
			<!--Course message and desc -->

			<?php
				echo $this->loadTemplate('message');
			?>
			<!--Course message and desc ends -->

			<!-- Course image section opens -->
			<div class="col-xs-12 col-sm-3 pl-0">
				<div class="relative course-image mb-10" style="background-image: url('<?php echo $course->image;?>');" itemprop="image" alt="<?php echo $course->title;?>"  id="<?php echo 'img'.$course->id;?>">
					<div class="pin__details pin__details--top">
						<div class="cat">
							<?php
								 echo implode(" > ", $this->course_categories);
							?>
						</div>
					</div>
				</div>
			</div>
			<!-- Course image section ends -->

			<!-- Course desc section ends -->
			<div class="course-desc col-xs-12 col-sm-9 pl-5">
				<h1 itemprop="name" class="course-title my-0">
					<?php echo $course->title;	?>
				</h1>

				<div class="course-date mb-5 hidden">
					<span class="mr-10">
						<img class="d-inline valign-base invert" src="<?php echo Uri::root();?>templates/tjbase5/assets/custom/images/assets/enrolled-users.svg"/>
						Enrolled: <?php echo count($this->totalEnrolledUsers); ?>
					</span>
					<span>
						<a data-toggle="tab" href="#discussions">
							<img src="<?php echo Uri::root();?>templates/tjbase5/assets/custom/images/assets/chat-msg-unread.svg">
						</a>
					</span>
				</div>

				<?php
				if (empty($creatorInfo->avatar))
				{
					$creatorInfo->avatar = JUri::root(true) . '/media/com_tjlms/images/default/user.png';
				} ?>
				<div class="course-date mb-5">
					<span class="mr-15">
						Instructor:
						<?php
						if (!empty($creatorInfo->profileurl))
						{
							?>
							<a class="" target="_blank" href="<?php echo $creatorInfo->profileurl?>" style="text-decoration: none !important;" >
							<?php
						} ?>
						<img class="img-circle" src="<?php echo $creatorInfo->avatar; ?>"
						class="img-circle d-inline-block user-image pull-left mr-10" width="20" alt="<?php echo $creatorInfo->name; ?>">
						<?php
						if (!empty($creatorInfo->profileurl))
						{
							?>
							</a>
							<?php
						} ?>
						<?php echo $creatorInfo->name; ?>
					</span>

					<!-- social sharing div starts -->
				<?php if($this->tjlmsparams->get('social_sharing')) :?>


				<span class="d-inline-block hidden-xs" style="height: 12px;">
					<?php
					if($this->tjlmsparams->get('social_shring_type')=='addthis')
					{
						$pid = $this->tjlmsparams->get('addthis_publishid');

						if(!empty($pid))
						{
							$add_this_js='http://s7.addthis.com/js/300/addthis_widget.js';
							$document->addScript($add_this_js);

							$add_this_share='
							<!-- AddThis Button BEGIN -->
							<div class="addthis_toolbox addthis_default_style">
							<a class="addthis_button_facebook_like" fb:like:layout="button_count" class="addthis_button" addthis:url="'.$this->courseDetailsUrl.'"></a>
							<a class="addthis_button_google_plusone" g:plusone:size="medium" class="addthis_button" addthis:url="'.$this->courseDetailsUrl.'"></a>
							<a class="addthis_button_tweet" class="addthis_button" addthis:url="'.$this->courseDetailsUrl.'"></a>
							<a class="addthis_button_pinterest_pinit" class="addthis_button" addthis:url="'.$this->courseDetailsUrl.'"></a>
							<a class="addthis_counter addthis_pill_style" class="addthis_button" addthis:url="'.$this->courseDetailsUrl.'"></a>
							</div>
							<script type="text/javascript">
								var addthis_config ={ pubid: "'.$pid.'"};
							</script>
							<script type="text/javascript" src="//s7.addthis.com/js/300/addthis_widget.js#pubid="'.$pid.'"></script>
							<!-- AddThis Button END -->' ;

							//$integrationsHelper=new integrationsHelper();
							//$integrationsHelper->loadScriptOnce($add_this_js);
							//output all social sharing buttons
							echo' <div id="rr" style="">
								<div class="social_share_container">
								<div class="social_share_container_inner">'.
									$add_this_share.
								'</div>
							</div>
							</div>
							';
						}
					}
					else
					{
						$native_share = Uri::root(true) . '/components/com_tjlms/assets/js/native_share.js';
						echo "<script type='text/javascript' src='".$native_share."'></script>";
						echo '<div id="fb-root"></div>';
						echo '<div class="tjlms_horizontal_social_buttons">';

						echo '<div class="pull-left"><div class="fb-share-button"
								data-href="'.$this->courseDetailsUrl.'"
								data-layout="button_count">
							  </div></div>';

						echo '<div class="pull-left">
								&nbsp; <a href="https://twitter.com/share" class="twitter-share-button" data-url="'.$this->courseDetailsUrl.'" data-counturl="'.$this->courseDetailsUrl.'"  data-lang="en">Tweet</a>
							</div>';
						echo '</div>
							<div class="clearfix"></div>';
					}
					?>
				</span>

				<?php endif; ?>
				<!-- social sharing div ends -->

				</div>

				<?php
				if ($this->item->enrolled == 0)
				{?>
					<div class="shrink-div">
						<p class="long_desc text-break">
						<?php
						$short_desc_char = $this->tjlmsparams->get('pin_short_desc_char', 305, 'INT');

						if (strlen($course->short_desc) >= $short_desc_char)
						{
							echo HTMLHelper::_('string.truncate', $this->escape($course->short_desc), $short_desc_char, false);
						}
						else
						{
							echo $this->escape($course->short_desc);
						}
						?>
						</p>
					</div>
				<?php }?>

				<?php if ($this->courseProgress['completionPercent'] == '100') { ?>
						<div class="pull-left mb-10">
							<?php
								if (strlen($this->item->short_desc) >= $shortDescChar)
								{
									echo HTMLHelper::_('string.truncate', $this->escape($this->item->short_desc), $shortDescChar, false);
								}
								else
								{
									echo $this->escape($this->item->short_desc);
								}
							?>
						</div>
				<?php } ?>

				<div class="mt-20 course-plans">
					<div class="row">

					<?php
					if (($this->item->type == 1 && !$allowCreator) || ($this->item->type == 1 && $allowCreator && $course->created_by != $user->id))
					{
						$courseDataBuy             = array();
						$courseDataBuy['id']       = $this->item->id;
						$courseDataBuy['allowBuy'] = $this->item->allowBuy;
						$courseDataBuy['checkPrerequisiteCourseStatus'] = $this->checkPrerequisiteCourseStatus;
						echo LayoutHelper::render('course.buy', $courseDataBuy);
					}
					elseif(($this->item->allowEnroll && !$allowCreator) || ($this->item->allowEnroll && $allowCreator && $course->created_by != $user->id))
					{
						$courseDataEnroll          = array();
						$courseDataEnroll['id']    = $this->item->id;
						$courseDataEnroll['title'] = $this->item->title;
						$courseDataEnroll['jlikeresult'] = $jlikeresult[0];
						$courseDataEnroll['checkPrerequisiteCourseStatus'] = $this->checkPrerequisiteCourseStatus;
						echo LayoutHelper::render('course.enroll', $courseDataEnroll);
					}

					if (($this->item->userOrder->status == "C" || $this->item->userEnrollment->id) && !empty($this->item->toc))
					{
						echo $this->loadTemplate('resume');

					}
					?>
					</div>
				</div>



			</div>
			<!-- Course desc section ends -->

		</div>
	</div>
</div>
