<?php
/**
 * @version    SVN: <svn_id>
 * @package    JTicketing
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2015 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later.
 */

defined('_JEXEC') or die;
jimport('joomla.plugin.plugin');

/**
 * Class for getting user events based on user id
 *
 * @package     JTicketing
 * @subpackage  component
 * @since       1.0
 */
class JticketApiResourceEventlist extends ApiResource
{
	/**
	 * Get Event data
	 *
	 * @return  json user list
	 *
	 * @since   1.0
	 */
	public function get()
	{
		$com_params  = JComponentHelper::getParams('com_jticketing');
		$integration = $com_params->get('integration');
		$input       = JFactory::getApplication()->input;
		$lang      = JFactory::getLanguage();
		$extension = 'com_jticketing';
		$base_dir  = JPATH_SITE;
		$lang->load($extension, $base_dir);

		$search = $input->get('search', '', 'STRING');
		$userid = $input->get('userid', '', 'INT');

		$obj_merged = array();
		$res	=	new stdClass;
		$res->result = array();
		$res->empty_message = '';

		$jticketingmainhelper = new jticketingmainhelper;
		$plugin = JPluginHelper::getPlugin('api', 'jticket');

		$events = $jticketingmainhelper->GetUserEventsAPI($userid, '', $search);
		$events[0]->id = "252";
		$events[0]->title = "Trainings on Training Skills, Adult Pedagogical Aspects, Delivery Mechanisms and Instruction Methods - Bikaner";
		$events[0]->startdate = "Monday, 3rd April 2023";
		$events[0]->enddate = "Friday, 7th April 2023";
		$events[0]->location = "Jaipur - Revenue Research and Training Institute - Ajmer";
		$events[0]->avtar = "https://trial.vowel.work/deloittertpp/media/com_jticketing/events/images/L_1675257602_TQdMq_fluence.png";

		$events[1]->id = "253";
		$events[1]->title = "Test Event April 2023";
		$events[1]->startdate = "Wednesday, 5th April 2023";
		$events[1]->enddate = "Sunday, 9th April 2023";
		$events[1]->location = "REIL Mansarovar, Jaipur";
		$events[1]->avtar = "https://trial.vowel.work/deloittertpp/media/com_jticketing/events/images/L_1675257602_TQdMq_fluence.png";

		$res = new stdClass;

		if ($events)
		{
			$res->result    = $events;
		}
		else
		{
			$res->result = array();
			$res->empty_message = JText::_("COM_JTICKETING_NO_EVENT_DATA_USER");
		}

		$this->plugin->setResponse($res);
	}
}
