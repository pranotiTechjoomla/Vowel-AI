<?php
/**
 * @package     TJLms
 * @subpackage  com_shika
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2019 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
defined('_JEXEC') or die('Restricted access');
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

JHTML::_('bootstrap.tooltip');
$document = Factory::getDocument();
$course = $this->item;
$descShown = 0;
$currency 			= $this->tjlmsparams->get('currency', '', 'STRING');


JPluginHelper::importPlugin('content');
$jlikeresult = Factory::getApplication()->triggerEvent('OnAftercourseTitle', array('com_tjlms.course',$this->course_id,$course->title));
?>

<div class="col-xs-12 py-10 px-0">
	<h1 itemprop="name">
		<?php echo $course->title;	?>
	</h1>
<!--
<div class="small hidden-xs"><?php  //echo Text::_('TJLMS_COURSE_NAME'). implode(" > ", $this->course_categories); ?></div>
-->
</div>
		
