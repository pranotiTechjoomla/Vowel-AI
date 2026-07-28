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
define('REGISTER_USER_ID', 2);
jimport('joomla.application.component.controllerform');
jimport('joomla.filesystem.folder');
jimport('joomla.html.html');
jimport('joomla.application.component.model');

/**
 * File upload controller class.
 *
 * @since  1.0.0
 */
class MultiagencyControllerUserimport extends JControllerForm
{
	/**
	 * CSV file data store in entroll table of Tjlms.
	 *
	 * @return  void
	 *
	 * @since   1.0.0
	 */
	public function csvImport()
	{
		header('Cache-Control: no-cache, must-revalidate');
		header('Content-type: application/json');

		$oluser_id = JFactory::getUser()->id;

		/* If user is not logged in*/
		if (!$oluser_id)
		{
			$ret['OUTPUT']['flag']	=	0;
			$ret['OUTPUT']['msg']	=	JText::_('COM_USER_MUST_LOGIN_TO_UPLOAD');
			echo json_encode($ret);
			jexit();
		}

		$input = JFactory::getApplication()->input;

		$tjlmsparams = JComponentHelper::getParams('com_multiagency');

		$files = $input->files;
		$post = $input->post;

		$file_to_upload	=	$files->get('FileInput', '', 'ARRAY');
		$filepath = 'media/com_multiagency/userimport/';
		$notify_user	=	$post->get('notify_user_import', '', 'INT');

		$return = 1;
		$msg = '';

		$file_attached	= $file_to_upload['tmp_name'];
		$filename = $file_to_upload['name'];
		$filepath_with_file = $filepath . $filename;
		$newfilename = $filename;

		/* Save csv content to question table */
		JModelLegacy::addIncludePath(JPATH_SITE . '/components/com_multiagency/models', 'userimport');
		$saveCsv = JModelLegacy::getInstance('UserImport', 'MultiagencyModel');

		$result = $saveCsv->saveCsvContent($file_to_upload, $notify_user);

		$filename = $file_to_upload['name'];

		/*$return = $result['return'];
		$msg = $result['msg'];
		$msg1 = $result['msg1'];*/

		$ret['OUTPUT'] = $result;
		echo json_encode($ret);
		jexit();
	}
}
