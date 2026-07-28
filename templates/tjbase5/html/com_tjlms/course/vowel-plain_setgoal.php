<?php
/**
 * @package     TJLms
 * @subpackage  com_shika
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2019 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access.
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;

$userData        = Factory::getUser();

// Show set goal
if ($this->item->enrolled == 1 && $this->item->userEnrollment->state == 1 && $this->item->canEnroll == 1 && $this->item->userCourseTrack->status != "C")
{
	$result = $this->dispatcher->trigger('showSetGoalBtn',array('com_tjlms.course',$this->item->id, $this->item->title));

	if(!empty($result))
	{
		echo $result[0];
	}
}
elseif (!$userData->guest && $this->item->enrolled == 0 && $this->item->type == 0)
{
	$result = $this->dispatcher->trigger('showSetGoalBtn',array('com_tjlms.course',$this->item->id, $this->item->title));

	if(!empty($result))
	{
		echo $result[0];
	}

}
