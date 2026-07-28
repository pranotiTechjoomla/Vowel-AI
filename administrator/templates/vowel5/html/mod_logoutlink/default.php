<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  mod_version
 *
 * @copyright   Copyright (C) 2005 - 2016 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;
$app             = JFactory::getApplication();
$doc             = JFactory::getDocument();
$lang            = JFactory::getLanguage();
$language  = $doc->language;
$direction = $doc->direction;
$input           = $app->input;
$hidden = $app->input->get('hidemainmenu');
$baseurl = JUri::base();
$sitename = htmlspecialchars($app->get('sitename', ''), ENT_QUOTES, 'UTF-8');
$user            = JFactory::getUser();

// Gets the FrontEnd Main page Uri
$frontEndUri = JUri::getInstance(JUri::root());
$frontEndUri->setScheme(((int) $app->get('force_ssl', 0) === 2) ? 'https' : 'http');
$mainPageUri = $frontEndUri->toString();
?>
<div class="d-inline">
		<a class="brand hidden-desktop hidden-tablet" href="<?php echo $mainPageUri; ?>" title="<?php echo JText::sprintf('MOD_LOGOUTLINK_PREVIEW', $sitename); ?>" target="_blank"><?php echo JHtml::_('string.truncate', $sitename, 14, false, false); ?>
			<i class="fa fa-sign-out" aria-hidden="true"></i></a>

		<div class="d-inline nav-collapse collapse">
			<ul id="logout-user" class="mr-10 nav nav-user<?php echo ($direction == 'rtl') ? ' pull-left' : ' pull-right'; ?>">
					
					<span class="ml-20 d-inline-block"><?php echo $user->name; ?> &nbsp</span>

					<li class="dropdown d-inline-block">
					<a class="<?php echo ($hidden ? ' disabled' : 'dropdown-toggle'); ?>" data-bs-toggle="<?php echo ($hidden ? '' : 'dropdown'); ?>" <?php echo ($hidden ? '' : 'href="#"'); ?>><i class="fa fa-user" aria-hidden="true"></i>
					</a>
					<ul class="dropdown-menu">
						<?php if (!$hidden) : ?>
							<!--
							<li>
								<span>
									<span class="icon-user"></span>
									<strong><?php echo $user->name; ?></strong>
								</span>
							</li>

							<li class="divider"></li>

							<li>
								<a href="index.php?option=com_admin&amp;task=profile.edit&amp;id=<?php echo $user->id; ?>"><?php echo JText::_('MOD_LOGOUTLINK_EDIT_ACCOUNT'); ?></a>
							</li>

							<li class="divider"></li>
							-->

							<li class="">
								<a href="<?php echo JRoute::_('index.php?option=com_login&task=logout&' . JSession::getFormToken() . '=1'); ?>"><?php echo JText::_('MOD_LOGOUTLINK_LOGOUT'); ?></a>
							</li>
						<?php endif; ?>
					</ul>
				</li>
			</ul>
			<a class="brand visible-desktop visible-tablet" href="<?php echo $mainPageUri; ?>" title="<?php echo JText::sprintf('MOD_LOGOUTLINK_PREVIEW', $sitename); ?>" target="_blank"><?php echo JHtml::_('string.truncate', $sitename, 14, false, false); ?>
				<i class="fa fa-sign-out" aria-hidden="true"></i></a>
		</div>
		<!--/.nav-collapse -->
	</div>
