<?php
/* ======================================================
 # Limit Active Logins for Joomla! - v1.0.3 (free version)
 # -------------------------------------------------------
 # For Joomla! CMS (v3.x)
 # Author: Web357 (Yiannis Christodoulou)
 # Copyright (©) 2014-2021 Web357. All rights reserved.
 # License: GNU/GPLv3, http://www.gnu.org/licenses/gpl-3.0.html
 # Website: https:/www.web357.com
 # Demo: https://limitactivelogins.web357.com/
 # Support: support@web357.com
 # Last modified: Wednesday 02 June 2021, 11:32:54 AM
 ========================================================= */

defined('_JEXEC') or die;
JHtml::_('bootstrap.tooltip');
?>
<div class="container-fluid">
	<div class="row-fluid">
		<span class="w357-col-span span8">
			<div class="row-fluid">
				<div class="clearfix">
					<ul class="w357-cpanel-icons clearfix">
						<li>
							<a href="<?php echo JURI::base() ?>index.php?option=com_limitactivelogins&view=logs&layout=grouped_by_user&filter[search]=">
								<span class="icon-user"></span>
								<span><?php echo JText::_("COM_LIMITACTIVELOGINS_LOGGED_IN_USERS_GROUPED_BY_USER") ?></span>
							</a>
						</li>
						<li>
							<a href="<?php echo JURI::base() ?>index.php?option=com_limitactivelogins&view=logs&filter[search]=">
								<span class="icon-users"></span>
								<span><?php echo JText::_("COM_LIMITACTIVELOGINS_LOGGED_IN_USERS_DETAILED") ?></span>
							</a>
						</li>
						<li>
							<a href="<?php echo JURI::base() ?>index.php?option=com_config&view=component&component=com_limitactivelogins&path=&return=<?php echo MD5(JURI::base()."index.php?option=com_limitactivelogins") ?>">
								<span class="icon-options"></span>
								<span><?php echo JText::_("COM_LIMITACTIVELOGINS_CONFIGURATION") ?></span>
							</a>
						</li>
						<?php  /* // TODO
						<li>
							<a href="https://docs.web357.com/" target="_blank">
								<span class="icon-book"></span>
								<span><?php echo JText::_("COM_LIMITACTIVELOGINS_DOCUMENTATION")?></span>
							</a>
						</li>
						*/ ?>
					</ul>
				</div>
			</div>
			<div class="row-fluid w357-cpanel-stats" style="margin-top:30px;">
				<div class="clearfix">
					<div class="well">
						<a href="index.php?option=com_limitactivelogins&view=logs">
							<h3><?php echo JText::_("COM_LIMITACTIVELOGINS_MOST_RECENT_LOGINS") ?></h3>
						</a>
						<?php if (!empty($this->LatestSessions)): ?>
						<table class="table table-striped">
							<thead>
								<tr>
									<th class="center"><?php echo JText::_("Session ID")?></th>
									<th class="center"><?php echo JText::_("Username")?></th>
									<th class="center"><?php echo JText::_("IP Address")?></th>
									<th class="center"><?php echo JText::_("Country")?></th>
									<th class="center"><?php echo JText::_("User Agent")?></th>
									<th class="center"><?php echo JText::_("Browser")?></th>
									<th class="center"><?php echo JText::_("Operating System")?></th>
									<th class="center"><?php echo JText::_("DateTime")?></th>
								</tr>
							</thead>
							<tbody>
								<?php foreach ($this->LatestSessions as $item): 
								$canEdit    = $this->user->authorise('core.edit', 'com_limitactivelogins');	
								?>
								<tr>
									<td width="5%" class="center">

										<?php if ($canEdit) : ?>
											<a href="<?php echo JRoute::_('index.php?option=com_limitactivelogins&task=log.edit&id='.(int) $item->id); ?>">
												<?php echo $this->escape($item->id); ?>
											</a>
										<?php else : ?>
											<?php echo $this->escape($item->id); ?>
										<?php endif; ?>

										<?php if ($this->session->getId() === $item->session_id): ?>
											<p style="color: orange;margin-top:5px;">Current session (It's you)</p>
										<?php endif ?>
									</td>
									<td width="10%" class="center">
										<?php echo $item->username; ?>
									</td>

									<td width="10%" class="center">
										<?php echo $item->ip_address; ?>
									</td>

									<td width="10%" class="center">
										<?php echo $item->country; ?><br>
									</td>

									<td width="10%" class="center">

										<?php if(strlen($item->user_agent) > 25): ?>
											<span class="hasTooltip" title="<?php echo JHtml::_('tooltipText', $this->escape($item->user_agent)); ?>">
											<span title="<?php echo $this->escape($item->user_agent); ?>">
												<?php echo trim(substr($this->escape($item->user_agent), 0, 25)) . '&hellip;'; ?>
											</span>
										<?php else: ?>
											<?php echo $this->escape($item->user_agent); ?>
										<?php endif; ?>

									</td>
									
									<td width="15%" class="center">
										<?php echo ($item->browser != 'Unknown (?)' ? $item->browser : '--unknown--'); ?>
									</td>

									<td width="10%" class="center">
										<?php echo ($item->operating_system != 'Unknown' ? $item->operating_system : '--unknown--'); ?>
									</td>

									<td width="15%" class="center">
										<?php echo JHtml::_('date', $item->datetime, JText::_('d M Y, H:i:s')); ?>
									</td>
									
								</tr>
								<?php endforeach; ?>
							</tbody>
						</table>
						<p>
							<a class="btn btn-small btn-primary" href="index.php?option=com_limitactivelogins&view=logs">
								<?php echo JText::_("View all") ?>
							</a>
						</p>
						<?php else: ?>
						<p>
							<?php echo JText::_('There are currently no users online.'); ?>
						</p>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</span>
		<span class="w357-col-span span4">
			<?php echo Web357Framework\Functions::updateChecker("com_limitactivelogins", JText::_('COM_LIMITACTIVELOGINS')); ?>

			<?php echo JHtml::_('bootstrap.startAccordion', "info", array('active' => 'slide0')); ?>

			<?php echo JHtml::_('bootstrap.addSlide', "info", JText::_("COM_LIMITACTIVELOGINS"), 'slide0'); ?>
			<?php echo Web357Framework\Functions::controlPanelProductInfoHTMLTable("com_limitactivelogins", JText::_('COM_LIMITACTIVELOGINS')); ?>
			<?php echo JHtml::_('bootstrap.endSlide'); ?>

			<?php echo JHtml::_('bootstrap.endAccordion'); ?>

		</span>
	</div>
</div>

<?php echo Web357Framework\Functions::showFooter("com_limitactivelogins", JText::_('COM_LIMITACTIVELOGINS_CLEAN')); ?>
