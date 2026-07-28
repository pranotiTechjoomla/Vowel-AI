<?php
// No direct access
defined('_JEXEC') or die;

jimport('joomla.plugin.plugin');

use Joomla\CMS\Factory;
use Joomla\Registry\Registry;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

/**
 * User Api.
 *
 * @package     Joomla.Administrator
 * @subpackage  com_api
 *
 * @since       1.0
 */
class LmsApiResourceLessonslibrary extends ApiResource
{
	protected $items = array();

	protected $userId = 0;

	protected $isMobileLesson = 0;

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

		JLoader::import('components.com_tjlms.models.lessons', JPATH_SITE);
		$lessonsModel = BaseDatabaseModel::getInstance('lessons', 'TjlmsModel', array('ignore_request' => true));

		$input        = Factory::getApplication()->input;
		$filter       = InputFilter::getInstance();
		$filtersArray = $input->get('filters', array(), 'ARRAY');
		$this->isMobileLesson = $input->get('isMobileLesson', '', 'INT');

		/*set menu params in the state*/
		$menuParams = new Registry;
		$lessonsModel->setState('params', $menuParams);

		$lessonsModel->setState('com_tjlms.filter.in_lib', '1');
		$lessonsModel->setState('com_tjlms.filter.format', 'textmedia');

		$limit      = $input->getInt('limit', 0);
		$lessonsModel->setState('list.limit', $limit);
		$limitstart = $input->getInt('limitstart', 0);
		$lessonsModel->setState('list.start', $limitstart);

		$this->items = $lessonsModel->getItems();

		// Get the validation messages.
		$errors = $lessonsModel->getErrors();

		if (!empty($errors))
		{
			$msg = array();

			// Push up to three validation messages out to the user.
			for ($i = 0, $n = count($errors); $i < $n && $i < 3; $i++)
			{
				if ($errors[$i] instanceof Exception)
				{
					$msg[] = $errors[$i]->getMessage();
				}
				else
				{
					$msg[] = $errors[$i];
				}
			}

			ApiError::raiseError("400", implode("\n", $msg), 'APIValidationException');
		}

		// Process data for APIs
		$this->getApiItems();

		$result->result = $this->items;
		$result->total  = $lessonsModel->gettotal();
		unset($this->items);
		$this->plugin->setResponse($result);

		return;
	}

	/**
	 * Method to process courses data for API.
	 *
	 * @return  null
	 *
	 * @since   1.0.0
	 */
	private function getApiItems()
	{
		if (!empty($this->items))
		{
			foreach ($this->items as $ind => &$objCopy)
			{
				$this->getLessonMediaSource($objCopy);
				if (is_null($objCopy))
				{
					unset($this->items[$ind]);
					continue;
				}
			}

			$this->items = array_values($this->items);
		}
	}

	/**
	 * Method to process courses data for API.
	 *
	 * @param   MIX  &$plans  Plans data
	 *
	 * @return  null
	 *
	 * @since   1.0.0
	 */
	private function getLessonMediaSource(&$objCopy)
	{
		if (!empty($objCopy))
		{	
			$db = Factory::getDbo();
			$queryForFormat = $db->getQuery(true);
			$queryForFormat->select($db->qn(array('m.source')));
			$queryForFormat->from($db->qn('#__tjlms_media', 'm'));
			$queryForFormat->join('LEFT', $db->qn('#__tjlms_lessons', 'l') . '
			ON(' . $db->qn('l.media_id') . '=' . $db->qn('m.id') . ')');
			$queryForFormat->where($db->qn('l.id') . ' = ' . $db->q((int) $objCopy->id));
			if($this->isMobileLesson == 1)
			{
				$queryForFormat->where($db->qn('m.sub_format') . ' = ' . $db->q('nativeeditor.source'));
			}
			else
			{
				$queryForFormat->where($db->qn('m.sub_format') . ' = ' . $db->q('tjlmslessonlink.url'));
			}
			$db->setQuery($queryForFormat);
			$res = $db->loadObject();

			if ($res)
			{
				$objCopy->source = $res->source;
			}
			else
			{
				$objCopy = null;
			}
		}
	}
}
