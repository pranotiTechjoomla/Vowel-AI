<?php
/**
 * @package     JTicketing
 * @subpackage  com_jticketing
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access to this file
defined('_JEXEC') or die('Restricted access');
?>
<tr>
	<td class="col-xs-3 col-md-1">
		<?php
		if (!empty($this->eventAttendeeInfo->owner_id) && !empty($this->eventAttendeeInfo->avatar))
		{
			$profileImg = $this->eventAttendeeInfo->avatar;
		}
		else
		{
			$profileImg = JUri::root(true) . '/media/com_jticketing/images/default_avatar.png';
		}
		?>
		<div class="organizer-profile p-5 center">
			<img src="<?php echo $profileImg; ?>" class="img-circle img-responsive" alt="<?php echo JText::_('COM_JTICKETING_EVENT_OWNER_AVATAR')?>">
		</div>
	</td>
	<td class="col-xs-9 col-md-11" style="width:85%;" data-title="<?php echo JText::_("COM_JTICKETING_ATTENDER_NAME"); ?>">
		<?php echo $this->eventAttendeeInfo->name ? ucfirst($this->eventAttendeeInfo->name) : JText::_('COM_JTICKETING_GUEST');?>
	</td>
</tr>
