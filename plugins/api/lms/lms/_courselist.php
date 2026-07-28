<?php
// No direct access
defined('_JEXEC') or die;

jimport('joomla.plugin.plugin');

use Joomla\CMS\Factory;
use Joomla\Registry\Registry;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

/**
 * User Api.
 *
 * @package     Joomla.Administrator
 * @subpackage  com_api
 *
 * @since       1.0
 */
class LmsApiResourceCourselist extends ApiResource
{
	protected $items = array();

	/**
	 * Function post
	 *
	 * @return void
	 */
	public function post()
	{
		$this->plugin->setResponse("Use GET method");

		return;
	}

	/**
	 * Function get for users record.
	 *
	 * @return void
	 */
	public function get()
	{
		$result = new stdClass;

		JLoader::import('components.com_tjlms.models.courses', JPATH_SITE);
		$coursesModel = BaseDatabaseModel::getInstance('courses', 'TjlmsModel', array('ignore_request' => true));

		$input        = Factory::getApplication()->input;
		$filter       = InputFilter::getInstance();
		$filtersArray = $input->get('filters', array(), 'ARRAY');

		$items = array();
		$items[0]->course_id = "35";
		$items[0]->course_title = "Training course test";
		$items[0]->course_description = "test";
		$items[0]->course_cat_id = "51";
		$items[0]->course_cat_title = "Online";
		$items[0]->course_creator_id = "144";
		$items[0]->course_creator_name = "Poonam Baravkar";
		$items[0]->course_alias = "training-course-test";
		$items[0]->course_image = "https://trial.vowel.work/deloittertpp//media/com_tjlms/images/default/course.png";
		$items[0]->course_url = "http://trial.vowel.work/deloittertpp/component/tjlms/training-course-test?Itemid=0";
		$items[0]->enrolled_users_cnt = "4";
		$items[0]->user_enrolled = "0";
		$items[1]->course_id = "27";
		$items[1]->course_title = "Foundation course on Public Procurement";
		$items[1]->course_description = "Capacity building initiative by the Finance Department, Government of Rajasthan to enhance the capabilities of the officials in Public Procurement.";
		$items[1]->course_cat_id = "51";
		$items[1]->course_cat_title = "Online";
		$items[1]->course_creator_id = "77";
		$items[1]->course_creator_name = "Vowel Admin";
		$items[1]->course_alias = "foundation-course-on-public-procurement-assessment";
		$items[1]->course_image = "https://trial.vowel.work/deloittertpp/media/com_tjlms/images/courses/M_1667827598_mask_group_1.png";
		$items[1]->course_url = "http://trial.vowel.work/deloittertpp/component/tjlms/foundation-course-on-public-procurement-assessment?Itemid=0";
		$items[1]->enrolled_users_cnt = "25";
		$items[1]->user_enrolled = "0";

		$result->result = $items;
		$this->plugin->setResponse($result);

		return;
	}
}
