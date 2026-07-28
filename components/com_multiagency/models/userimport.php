<?php
/**
 * @package    Shika
 * @author     TechJoomla | <extensions@techjoomla.com>
 * @copyright  Copyright (C) 2005 - 2014. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 * Shika is free software. This version may have been modified pursuant
 * to the GNU General Public License, and as distributed it includes or
 * is derivative of works licensed under the GNU General Public License or
 * other free or open source software licenses.
 */

// No direct access
defined('_JEXEC') or die;

jimport('joomla.application.component.modellist');

use Joomla\CMS\Plugin\PluginHelper;

/**
 * File upload controller class.
 *
 * @since  1.0.0
 */
class MultiagencyModelUserImport extends JModelForm
{
	/**
	 * Method to get the table
	 *
	 * @param   string  $type    Name of the JTable class
	 * @param   string  $prefix  Optional prefix for the table class name
	 * @param   array   $config  Optional configuration array for JTable object
	 *
	 * @return  JTable|boolean JTable if found, boolean false on failure
	 */
	public function getTable($type = 'User', $prefix = 'MultiagencyTable', $config = array())
	{
		$this->addTablePath(JPATH_ADMINISTRATOR . '/components/com_multiagency/tables');

		return JTable::getInstance($type, $prefix, $config);
	}

	/**
	 * Method to get the profile form.
	 *
	 * The base form is loaded from XML
	 *
	 * @param   array    $data      An optional array of data for the form to interogate.
	 * @param   boolean  $loadData  True if the form is to load its own data (default case), false if not.
	 *
	 * @return    JForm    A JForm object on success, false on failure
	 *
	 * @since    1.6
	 */
	public function getForm($data = array(), $loadData = true)
	{
		// Get the form.
		$form = $this->loadForm('com_multiagency.user', 'userform', array(
			'control'   => 'jform',
			'load_data' => $loadData
			)
		);

		if (empty($form))
		{
			return false;
		}

		return $form;
	}

	/**
	 * Save question to table from csv
	 *
	 * @param   MIXED  $file_to_upload  file object
	 * @param   INT    $notify_user     notify user
	 *
	 * @return  ARRAY
	 *
	 * @since  1.0.0
	 */
	public function saveCsvContent($file_to_upload, $notify_user)
	{
		$input = JFactory::getApplication()->input;
		$lmsparams   = JComponentHelper::getParams('com_multiagency');
		$adminApproval = $lmsparams->get('admin_approval');

		JModelLegacy::addIncludePath(JPATH_SITE . '/components/com_multiagency/models', 'userform');
		$MultiagencyModelUserform = JModelLegacy::getInstance('UserForm', 'MultiagencyModel');

		$least_data = 0;
		$handle    = fopen($file_to_upload['tmp_name'], 'r');
		$rowNum = '';

		while (($data = fgetcsv($handle)) !== false)
		{
			if ($rowNum == 0)
			{
				// Parsing the CSV header
				$headers = array();

				foreach ($data as $d)
				{
					$headers[] = $d;
				}
			}
			else
			{
				// Parsing the data rows
				$rowData = array();

				foreach ($data as $d)
				{
					$rowData[] = $d;
				}

				if (count($headers) == count($rowData))
				{
					$userData[] = array_combine($headers, $rowData);
				}
			}

			$rowNum++;
		}

		$valueArray = array ('first_name','last_name','username','email');

		foreach ($headers as $key => $value)
		{
			if (!in_array($value, $valueArray))
			{
				if (strpos($value, 'course') || strpos($value, 'groupId'))
				{
					$output['return'] = 1;
					$output['errormsg'] = JText::sprintf('COM_USER_TITLE_MANAGEENROLLMENTS_IMPORT_ERROR_MSG', $value, '');
					$output['successmsg'] = '';

					return $output;
				}
			}
		}

		$acceptedQues = 0;

		$db = JFactory::getDbo();

		$alreadyAssign = $bad_user = $new_user = $enrol_success = $already_user = 0;
		$col_value = 0;
		$newlyAssigned = 0;

		$miss_col = 0;
		$emptyfile = 0;

		if (!empty($userData))
		{
			$totalUser = count($userData);

			if ($totalUser < 1)
			{
				$emptyfile = 1;
			}
			else
			{
				foreach ($userData as $eachUser)
				{
					$multiAgencyId = $eachUser['multiagency_id'];
					
					$roleId = '';

					if ($eachUser['agency_role'] == 'user')
					{
						$roleId = $lmsparams->get('agency_user_role');
					}
					elseif ($eachUser['agency_role'] == 'manager')
					{
						$roleId = $lmsparams->get('agency_manager_role');
					}
					else
					{
						$roleId = $lmsparams->get('agency_user_role');
					}

					if (!empty($eachUser))
					{
						$lname = '';
						$username = "";
						$start_date = '';
						$due_date = '';

						if (trim($eachUser['first_name']) == '' || trim($eachUser['email']) == '')
						{
							$col_value++;
						}
						else
						{
							foreach ($eachUser as $key => $value)
							{
								if (!array_key_exists('first_name', $eachUser) || !array_key_exists('last_name', $eachUser) || !array_key_exists('email', $eachUser))
								{
									$miss_col = 1;
									break;
								}

								if (!empty($value))
								{
									if ($key == 'email')
									{
										$userexist = $this->checkUserExit($value);

										if (!$userexist)
										{
											/*$no_users ++;*/

											$eachUser['agency_role'] = $roleId;
											$userid = $MultiagencyModelUserform->save($eachUser);

											if ($userid > 0)
											{
												$new_user ++;
											}
											else
											{
												// User already present or invalid user id
												$bad_user ++;
											}
										}
										else
										{
											$userAssigned = $this->checkUserAssigned($userexist, $multiAgencyId, $roleId);

											if (empty($userAssigned))
											{
													$newlyAssigned ++;
													$assignUser = $this->assignUser($userexist, $multiAgencyId, $roleId);
											}
											else
											{
												// Already assigned user
												$alreadyAssign ++;
											}

											// If old user check alredy entry created for enrollment for same user same course.
											$already_user ++;
										}
									}
								}
							}
						}
					}
				}
			}
		}

		$output['return'] = 1;
		$output['successmsg'] = '';
		$output['errormsg'] = '';

		if (empty($userData))
		{
			$output['errormsg'] = JText::_('COM_USER_TITLE_MANAGEENROLLMENTS_IMPORT_BLANK_FILE');
		}
		else
		{
		$output['successmsg'] = JText::sprintf('COM_USER_MANAGEENROLLMENTS_IMPORT_TOTAL_ROWS_CNT_MSG', count($userData));

			if ($emptyfile == 1)
			{
				$output['successmsg'] = "";
				$output['errormsg'] .= JText::_('COM_USER_CSV_IMPORT_EMPTY_FILE');
			}

			else
			{
				if ($miss_col)
				{
					$output['successmsg'] = "";
					$output['errormsg'] = JText::_('COM_USER_CSV_IMPORT_COLUMN_MISSING');
				}
				else
				{
					if ($new_user > 0)
					{
						if ($new_user == 1)
						{
							$output['successmsg'] .= "<br />" . JText::sprintf('COM_USER_MANAGEENROLLMENTS_IMPORT_NEW_USER_MSG', $new_user);
						}
						else
						{
							$output['successmsg'] .= "<br />" . JText::sprintf('COM_USER_MANAGEENROLLMENTS_IMPORT_NEW_USERS_MSG', $new_user);
						}

						if ($already_user > 0)
						{
							$output['successmsg'] .= "<br />" . JText::sprintf('COM_USER_MANAGEENROLLMENTS_IMPORT_ALREADY_USER', $already_user);
						}
					}

					if ($already_user == count($userData))
					{
							$output['errormsg'] .= "<br />" . JText::sprintf('COM_USER_MANAGEENROLLMENTS_IMPORT_ALREADY_USER_MSG', $already_user);
					}

					/* if ($adminApproval == 1)
					{
						 $output['errormsg'] .= "<br />" . JText::sprintf('COM_TJLMS_USER_NEED_ADMIN_APPROVAL');
					 }*/

					if ($bad_user > 0)
					{
						if ($bad_user == 1)
						{
							$output['errormsg'] .= "<br />" . JText::sprintf('COM_USER_TITLE_MANAGEENROLLMENTS_IMPORT_ALREADY_ENROLLED_MSG_ONE', $bad_user);
						}
						else
						{
							$output['errormsg'] .= "<br />" . JText::sprintf('COM_USER_MANAGEENROLLMENTS_BAD_USERDATA', $bad_user);
						}
					}

					if ($newlyAssigned > 0)
					{
						$output['successmsg'] .= "<br />" . JText::sprintf('COM_USER_TITLE_MANAGEENROLLMENTS_IMPORT_NEWLY_ASSIGNED', $newlyAssigned);
					}

					if ($alreadyAssign > 0)
					{
						$output['errormsg'] .= "<br />" . JText::sprintf('COM_USER_TITLE_MANAGEENROLLMENTS_IMPORT_ALREADY_ASSIGNED', $alreadyAssign);
					}

					if ($col_value > 0)
					{
						if ($col_value == 1)
						{
							$output['errormsg'] .= "<br />";
							$output['errormsg'] .= JText::sprintf('COM_USER_MANAGEENROLLMENTS_MANDATORY_FIELDS_ONE', $col_value);
						}
						else
						{
							$output['errormsg'] .= "<br />";
							$output['errormsg'] .= JText::sprintf('COM_USER_MANAGEENROLLMENTS_MANDATORY_FIELDS', $col_value);
						}
					}
				}
			}
		}

		return $output;
	}

	/**
	 * Check user exist in joomla.
	 *
	 * @param   string  $useremail  login user email.
	 *
	 * @return  int  Return user id.
	 *
	 * @since   1.0
	 */
	public function checkUserExit($useremail)
	{
		if ($useremail)
		{
			$db = JFactory::getDbo();

			// Check the customer id (in users table) already exist or not
			$query = $db->getQuery(true);

			$query->select($db->quoteName(array('id')));
			$query->from($db->quoteName('#__users'));
			$query->where($db->quoteName('email') . ' = ' . $db->quote($useremail) . 'OR' . $db->quoteName('username') . ' = ' . $db->quote($useremail));

			$db->setQuery($query);

			return $db->loadResult();
		}
	}

	/**
	 * Check user Assigned in joomla.
	 *
	 * @param   string  $useremail  login user email.
	 *
	 * @return  int  Return user id.
	 *
	 * @since   1.0
	 */
	public function checkUserAssigned($userId, $multiAgencyId, $roleId)
	{
		if ($userId)
		{
			
			PluginHelper::importPlugin('system');

			$userAssigned = Factory::getApplication()->triggerEvent('checkUserAssigned', array($userId, $multiAgencyId, $roleId));

			return $userAssigned[0];
		}
	}

	/**
	 * Check user exist in joomla.
	 *
	 * @param   string  $userId  login user email.
	 *
	 * @return  int  Return user id.
	 *
	 * @since   1.0
	 */
	public function assignUser($userId, $multiAgencyId, $roleId)
	{
		if ($userId)
		{
			//~ JTable::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_hierarchy/tables');
			//~ $tableInstance = JTable::getInstance('hierarchy', 'HierarchyTable');
			//~ $user = JFactory::getUser();

			//~ $userdata = new stdClass;
			//~ $userdata->id = '';
			//~ $userdata->asset_id = '0';
			//~ $userdata->subuser_id = $userId;
			//~ $userdata->user_id = $user->id;
			//~ $data = (array) $userdata;

			//~ // Insert the object into the hierarchy_user profile table.
			//~ $result_hierarchy_users = $tableInstance->save($data);

			
			PluginHelper::importPlugin('system');

			$result = Factory::getApplication()->triggerEvent('assignUser', array($userId, $multiAgencyId, $roleId));
			
			if (!$result[0])
			{
				return false;
			}
			
			return true;
		}
	}
}
