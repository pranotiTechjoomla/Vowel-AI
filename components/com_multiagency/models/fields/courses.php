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
 * Supports an HTML select list of courses
 *
 * @since  1.6
 */
class JFormFieldCourses extends JFormFieldList
{
	/**
	 * The form field type.
	 *
	 * @var     string
	 * @since   1.6
	 */
	protected $type = 'courses';

	/**
	 * Fiedd to decide if options are being loaded externally and from xml
	 *
	 * @var     integer
	 * @since   2.2
	 */
	protected $loadExternally = 0;

	/**
	 * The javascript onchange of the form field.
	 *
	 * @var    string
	 * @since  __DEPLOY_VERSION__
	 */
	protected $onchange;

	/**
	 * Method to get a list of options for a list input.
	 *
	 * @return  array       An array of HTMLHelper options.
	 *
	 * @since   11.4
	 */
	protected function getOptions()
	{
		$db = Factory::getDbo();
		$query = $db->getQuery(true);

		// Select the required fields from the table.
		$query->select('c.id, c.title');
		$query->from('`#__tjlms_courses` AS c');
		$query->where('c.state = 1');

		$query->Where($db->qn('c.type') . '=' . 1);
		$query->order($db->escape('c.title ASC'));

		$db->setQuery($query);

		// Get all countries.
		$allcourses = $db->loadObjectList();

		$options = array();
		$options[] = HTMLHelper::_('select.option', "", Text::_('COM_TJLMS_COUPON_COURSE'));

		foreach ($allcourses as $c)
		{
			$options[] = HTMLHelper::_('select.option', $c->id, $c->title);
		}

		if (!$this->loadExternally)
		{
			// Merge any additional options in the XML definition.
			$options = array_merge(parent::getOptions(), $options);
		}

		return $options;
	}

	/**
	 * Method to get the field input markup for a generic list.
	 * Use the multiple attribute to enable multiselect.
	 *
	 * @return  string  The field input markup.
	 *
	 * @since   __DEPLOY_VERSION__
	 */
	protected function getInput()
	{
		/*
		 * If there is a plan_id field we need to reload the page when the course_id
		 * is changed
		 */
		if ($this->form->getField('plan_id'))
		{
			/*
			 * Setting the onchange event to reload the page when the course
			 * has changed
			 */
			$this->onchange = 'courseHasChanged(this);';

			Factory::getDocument()->addScriptDeclaration("
			function courseHasChanged(element) {
				var course = jQuery(element);
				jQuery('input[name=task]').val('licence.reload');
				element.form.submit();
			}");
		}

		return parent::getInput();
	}

	/**
	 * Method to get a list of options for a list input externally and not from xml.
	 *
	 * @return  array       An array of HTMLHelper options.
	 *
	 * @since   2.2
	 */
	public function getOptionsExternally()
	{
		$this->loadExternally = 1;

		return $this->getOptions();
	}
}
