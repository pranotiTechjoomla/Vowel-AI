<?php
/**
 * @package     LMS_Shika
 * @subpackage  mod_lms_course_progress
 * @copyright   Copyright (C) 2009-2014 Techjoomla, Tekdi Technologies Pvt. Ltd. All rights reserved.
 * @license     GNU GPLv2 <http://www.gnu.org/licenses/old-licenses/gpl-2.0.html>
 * @link        http://www.techjoomla.com
 */
// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Router\Route;

JLoader::import('components.com_tjlms.helpers.main', JPATH_SITE);
$tjlmsHelper = new ComtjlmsHelper;

?>

<div class="panel-group">
	<div class="panel panel-default">
		<div class="panel-heading">
			<span class="panel-heading__title">
				<i class="fa fa-users"></i>
				<span><?php echo JText::_('COM_TJLMS_TAUGHT_BY')?></span>
			</span>
<!--
			<h6 class="font-600 pb-10 px-0 txt-upper"><?php echo JText::_('COM_TJLMS_TAUGHT_BY')?></h6>
-->
		</div>
		<div class="panel-body p-15">
			<div class="courseTaughtBy br-0 d-flex">
				
				<div class="courseTaughtBy__image">
					<?php if (empty($mod_data->getCreatedInfo->avatar)) : ?>
						<?php	$mod_data->getCreatedInfo->avatar = JUri::root(true).'/media/com_tjlms/images/default/user.png';	?>
					<?php endif;	?>
					<?php if (!empty($mod_data->getCreatedInfo->profileurl)) : ?>
							<a class="" target="_blank" href="<?php echo $mod_data->getCreatedInfo->profileurl?>" style="text-decoration: none !important;" >
					<?php endif; ?>
						<img src="<?php echo $mod_data->getCreatedInfo->avatar; ?>"  class="img-circle d-inline-block user-image pull-left mr-10" width="50" alt="<?php echo $mod_data->getCreatedInfo->name; ?>">
						<?php if (!empty($mod_data->getCreatedInfo->profileurl)) : ?>
					</a>
				<?php endif; ?>

				</div>
				<div class="courseTaughtBy__info">
					<span>
						<?php 
						$userName = ($show_user_or_username == 'name' ? $mod_data->getCreatedInfo->name : $mod_data->getCreatedInfo->username); ?>
						<h4 class="author-name mt-0"><?php echo $userName; ?></h4>

						<?php
							$link = Route::_(JUri::root(). "index.php?option=com_tjlms&view=courses&filter_search=&course_type=-1&course_cat=0&creator_filter=".$mod_data->getCreatedInfo->id."&course_status=0&limit=20", false);
					?>

						<p class="mb-0">
							<a href="<?php echo $link;?>">
								<?php echo "Courses by ".$userName; ?>
							</a>
						</p>

					</span>
					
					<?php if (!empty($mod_data->getCreatedInfo->profileurl)): ?>
					<?php if ($mod_data->tjlmsparams->get('social_integration') == 'easysocial'): ?>
						<span class="courseTaughtBy__action">
							<?php
								require_once( JPATH_ROOT . '/administrator/components/com_easysocial/includes/foundry.php' );
								// Render css codes
								Foundry::document()->init();
								// This will render the necessary javascripts on the page header.
								Foundry::document()->processScripts();
							?>

								<a href="javascript:void(0);"
								data-es-conversations-compose
								data-es-conversations-id="<?php echo $mod_data->getCreatedInfo->id;?>">
									<?php //echo JText::_("MOD_TJLMS_SEND_MESSAGE");?>
									<img src="<?php echo JUri::root();?>templates/tjbase5/assets/custom/images/assets/mail.svg"/>
								</a>
						</span>
					 <?php endif; ?>
				<?php endif ?>
				</div>

			</div>
		</div>
	</div>
</div>
