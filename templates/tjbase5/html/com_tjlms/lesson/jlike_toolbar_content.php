<?php
/**
 * @version    SVN: <svn_id>
 * @package    Tjlms
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2015 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later.
 */

// No direct access.
defined('_JEXEC') or die;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Factory;

?>
<div class="tjBs3 custom-form-style">
	<div id="annotation-list">
		<ul class="list-unstyled nav nav-tabs">
			<li>
			<?php  if (!empty($this->jLikepluginParams) && $this->jLikepluginParams->get('allow_user_lables') == 1){ ?>
				<a data-ref="notes" class="toolbar_buttons" data-js-attr="toolbar_buttons" title="<?php echo Text::_('COM_JLIKE_LIST_LABEL');?>">
					<div class="text-center">
						<img src="<?php echo JUri::root();?>templates/tjbase5/assets/custom/images/assets/thin-notes.svg"/>
						<span>Notes</span>
              		</div>
					
				</a>
			<?php } ?>
			</li>

			<li>
			<?php if (!empty($this->jLikepluginParams) && $this->jLikepluginParams->get('allow_comments') == 1){ ?>
				<a data-ref="comments" class="toolbar_buttons" data-js-attr="toolbar_buttons" title="<?php echo Text::_('COM_JLIKE_NOTES_LABEL');?>">
				<div class="text-center">
					<img src="<?php echo JUri::root();?>templates/tjbase5/assets/custom/images/assets/thin-comments.svg"/>
					<span> Comments</span>
				</div>
				</a>
			<?php } ?>
			</li>

<!--
			<li>
			<?php if (!empty($this->jLikepluginParams) && $this->jLikepluginParams->get('allow_comments') == 1){ ?>
				<span data-ref="lists" class="toolbar_buttons" data-js-attr="toolbar_buttons" title="<?php echo Text::_('COM_JLIKE_COMMENTS_LABEL');?>">
				<div class="text-center">
					<img src="<?php echo JUri::root();?>templates/tjbase5/assets/custom/images/assets/thin-attachments.svg"/>	
				</div>
					Resources
				</span>
			<?php } ?>
			</li>
-->
			
			<li>
			<?php if (1 != $this->olUser->guest && $this->allowAssocFiles == 1){ ?>
				<a data-ref="associatefiles" class="assocfilesbtn toolbar_buttons" data-js-attr="toolbar_buttons" title="<?php echo Text::_('COM_JLIKE_ASSOCIATE_FILE_LABEL');?>">
				<div class="text-center">
					<img src="<?php echo JUri::root();?>templates/tjbase5/assets/custom/images/assets/thin-attachments.svg"/>
					<span>Resources</span>
				</div>
				</a>
			<?php } ?>
			</li>
		</ul>
	</div>
<!--DIV CONTAINING DRWAER-->
<div id="lists" class="toolbar-content p-10">
	<small class="text-muted">
		<span><?php echo Text::_('COM_TJLMS_LIST_HELP_TEXT'); ?></span>
	</small>
	<div class="clearfix"></div>
	<?php
		JPluginHelper::importPlugin('content');
		$result = Factory::getApplication()->triggerEvent('onShowLists',array('com_tjlms.lesson',$lesson_data->id,$lesson_data->title));
		if(!empty($result))
		echo $result[0];
	?>
</div>
<div id="notes" class="toolbar-content p-10">
	<small class="text-muted mb-10">
		<span class=""><?php echo Text::_('COM_TJLMS_NOTE_HELP_TEXT_TJBASE5'); ?></span>
	</small>
	<div class="clearfix"></div>
		<?php
		JPluginHelper::importPlugin('content');
		$result = Factory::getApplication()->triggerEvent('onShowNotes',array('com_tjlms.lesson',$lesson_data->id,$lesson_data->title));
		if(!empty($result))
		echo $result[0];
	?>
</div>
<div id="comments" class="toolbar-content p-10">
	<?php
		JPluginHelper::importPlugin('content');
		$result = Factory::getApplication()->triggerEvent('onShowComments',array('com_tjlms.lesson',$lesson_data->id,$lesson_data->title));
		if(!empty($result))
		echo $result[0];
	?>
</div>
<div id="interaction" class="toolbar-content p-10">
<?php
	if (!empty($jLikeInteractions))
	{
		foreach($jLikeInteractions  as $jLikeInteraction)
		{
			if (!empty($jLikeInteraction->content))
			{
				echo $jLikeInteraction->content;
			}
		}
	}
?>
</div>
<?php if ($this->allowAssocFiles == 1): ?>

	<div class="associatefiles toolbar-content pt-10" id="associatefiles">
		<small class="text-muted">
			<span><?php echo Text::_('COM_TJLMS_ASSOC_FILES_HELP_TEXT_TJBASE5'); ?></span>
		</small>
		<div class="clearfix"></div>
		<hr class="hr hr-condensed">

	<?php if (!empty($this->lesson_typedata->associateFiles)): ?>

		<?php foreach($this->lesson_typedata->associateFiles as $assocFile): ?>

			<div class="assocfilecontainer">
				<div class="span1">
					<i class="icon-file"></i>
				</div>
				<div class="span10">
					<?php echo $assocFile->filename; ?>
				</div>
				<div class="span1">
					<?php
						$downloadUrl = URI::root() .'index.php?option=com_tjlms&task=lesson.downloadMedia&mid=' . $assocFile->media_id;

					?>
					<a target="_blank" href="<?php echo $downloadUrl; ?>" title="<?php echo Text::_('COM_TJLMS_ASSOC_FILES_DOWNLOAD'); ?>"><i class="fa fa-download"></i></a>
				</div>
			</div>
			<div class="clearfix"></div>
				<hr class="hr hr-condensed">
			<div class="clearfix"></div>

		<?php endforeach; ?>

	<?php else: ?>

		<div class="alert alert-warning">
			<?php echo Text::_('COM_TJLMS_NO_ASSOCIATE_FILES');?>
		</div>

	<?php endif; ?>
	</div>

<?php endif; ?>
</div>
