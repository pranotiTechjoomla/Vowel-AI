<?php
/**
 * @package     Shika
 * @subpackage  com_tjlms
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2019 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Plugin\PluginHelper;

?>
<?php $format = array('quiz', 'exercise', 'feedback');?>
<?php $resumeWindowClass = ' '; ?>

<?php if (in_array($lesson_data->format, $format) || $this->askforinput	== 1):
		$resumeWindowClass = 'resumeWindowPage';
endif; ?>

<div id="jlikeToolbar" class="container-fluid <?php echo $resumeWindowClass;?>">
	<div class="row">
		<div class="no-gutters tjBs3">
		<?php if ($this->showPlaylist == 1 && $this->mode != 'preview') : ?>
			<span data-js-attr="tjlms-lesson__playlist-toggle" class="toolbar_buttons text-center bars-top font-bold pull-left">
				<i class="playlist__close-icon fa fa-bars fa-2x display-none" title="<?php echo Text::_('COM_TJLMS_LESSON_SHOW_PLAYLIST'); ?>" data-js-id="playlist-open"></i>
				<i class="playlist__open-icon fa fa-bars fa-2x display-none" title="<?php echo Text::_('COM_TJLMS_LESSON_HIDE_PLAYLIST'); ?>" data-js-id="playlist-hide"></i>
			</span>
		<?php endif; ?>
		
			<span class="pull-left active-lessontitle ml-5">
			  <?php echo $lesson_data->title;?>
			</span>

			<div data-js-attr="tjlms-lesson__toolbar-container" class="d-flex pull-right">
				<span class="ml-10 pull-left jlike-container ml-auto">
					<?php if (!empty($this->jLikepluginParams) && $this->jLikepluginParams->get('allow_like') == 1){ ?>
						<?php
							PluginHelper::importPlugin('content');
							$result = Factory::getApplication()->triggerEvent('showlikebuttonforlesson',array('com_tjlms.lesson',$lesson_data->id,$lesson_data->title));
							if(!empty($result))
							echo $result[0];
						?>
					<?php } ?>
				</span>

				<div class="text-right jlikeToolbar__buttons" id="jlike_toolbar_buttons">

					<div class="d-inline-block">
<!--
				<span data-ref="jliketoolbar-menu" class="hidden toolbar_buttons">
					<i class="fa fa-bars"></i>
				</span>
-->

					<?php if (1 != $this->olUser->guest && $this->allowAssocFiles == 1){ ?>
<!--
						<span data-ref="associatefiles" class="assocfilesbtn toolbar_buttons" data-js-attr="toolbar_buttons" title="<?php echo Text::_('COM_JLIKE_ASSOCIATE_FILE_LABEL');?>">
							<img src="<?php echo JUri::root();?>templates/tjbase5/assets/custom/images/assets/download.svg">
							<div class="small hidden-xs mt-5">Download</div>
						</span>
-->
					<?php } ?>

					<?php
						if (!empty($jLikeInteractions))
						{
							foreach ($jLikeInteractions  as $jLikeInteraction)
							{
							?>
								<span data-ref="<?php echo $jLikeInteraction->ref;?>" class="toolbar_buttons" data-js-attr="toolbar_buttons"
								title="<?php echo Text::_('Show Interaction');?>">
									<i class="fa fa-dropbox"></i>
								</span>
							<?php
							}
						}
					?>
						<span data-js-attr="jlikeToolbar-close" class="toolbar_buttons closeBtn" title="<?php echo Text::_('COM_TJLMS_CLOSE');?>" data-js-id="test-close">
							<img src="<?php echo JUri::root();?>templates/tjbase5/assets/custom/images/assets/close.svg">
							<!-- <div class="small hidden-xs mt-5">Close</div> -->
						</span>
					</div>

					<div class="lesson__content">
						<?php
						if ($resumeWindowClass != 'resumeWindowPage')
						{
							?>
							<div id="RightNav" class="RightNavOpen">
								<ul class="list-unstyled mb-0 pt-5">
								
									<?php if (!empty($this->jLikepluginParams) && $this->jLikepluginParams->get('allow_annotation') == 1){ ?>
										<li>
										<span data-ref="notes" class="toolbar_buttons" data-js-attr="toolbar_buttons" title="<?php echo JText::_('COM_JLIKE_NOTES_LABEL');?>">
										  <img src="<?php echo JUri::root();?>templates/tjbase5/assets/custom/images/assets/notes.svg">
										</span>
										</li>
									<?php } ?>
								
									<?php if (!empty($this->jLikepluginParams) && $this->jLikepluginParams->get('allow_comments') == 1){ ?>
										<li>
										<span data-ref="comments" class="toolbar_buttons relative" data-js-attr="toolbar_buttons" title="<?php echo JText::_('COM_JLIKE_COMMENTS_LABEL');?>">
											<?php
											if ($this->comments_count)
											{
												?>
												<em class="comment-sup" id="total_comments">
													<?php echo $this->comments_count; ?>
												</em>
												<?php
											}
											?>
											<img src="<?php echo JUri::root();?>templates/tjbase5/assets/custom/images/assets/comment.svg">
										</span>
										</li>
									<?php } ?>
								
									<?php  if (!empty($this->jLikepluginParams) && $this->jLikepluginParams->get('allow_user_lables') == 1){ ?>
										<li>
										<span data-ref="associatefiles" class="toolbar_buttons" data-js-attr="toolbar_buttons" title="<?php echo JText::_('COM_JLIKE_LIST_LABEL');?>">
											<img src="<?php echo JUri::root();?>templates/tjbase5/assets/custom/images/assets/attachments.svg" class="">
										</span>
										</li>
									<?php } ?>
								</ul>
							</div>
							<?php
						}
						?>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>
