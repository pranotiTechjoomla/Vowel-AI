<?php
/**
 * @package     Multiagency
 * @subpackage  com_multiagency
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die();

use Joomla\CMS\Factory;
use Joomla\CMS\Form\FormHelper;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;

FormHelper::loadFieldClass('list');

/**
 * Shika plans dropdown list class
 * This is dependent field on the shika's course id and listen to the shika course change event
 *
 * @since  __DEPLOY_VERSION__
 */
class JFormFieldPlans extends JFormFieldList
{
	/**
	 * The form field type.
	 *
	 * @var		string
	 * @since	__DEPLOY_VERSION__
	 */
	protected $type = 'plans';

	/**
	 * The javascript onchange of the form field.
	 *
	 * @var    string
	 * @since  __DEPLOY_VERSION__
	 */
	protected $onchange;

	/**
	 * Fiedd to decide if options are being loaded externally and from xml
	 *
	 * @var		integer
	 * @since	__DEPLOY_VERSION__
	 */
	protected $loadExternally = 0;

	/**
	 * Method to get a list of options for a list input.
	 *
	 * @return	array		An array of HTMLHelper options.
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	protected function getOptions()
	{
		$db       = Factory::getDbo();
		$courseId = $this->form->getValue('course_id');
		$query    = $db->getQuery(true);
		$query->select("sp.id, Concat(sp.duration, ' (', sp.time_measure, ')') as title");
		$query->from('`#__tjlms_subscription_plans` AS sp');
		$query->where($db->qn('sp.course_id') . '=' . (int) $courseId);
		$db->setQuery($query);
		$plans = $db->loadObjectList();

		$options = array();
		$options[] = HTMLHelper::_('select.option', "", Text::_('COM_TJLMS_FIELD_PLANS_SELECT_OPTION'));

		foreach ($plans as $plans)
		{
			$options[] = HTMLHelper::_('select.option', $plans->id, $plans->title);
		}

		if (!$this->loadExternally)
		{
			$options = array_merge(parent::getOptions(), $options);
		}

		return $options;
	}

	/**
	 * Method to get a list of options for a list input externally and not from xml.
	 *
	 * @return	array		An array of HTMLHelper options.
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	public function getOptionsExternally()
	{
		$this->loadExternally = 1;

		return $this->getOptions();
	}
}
