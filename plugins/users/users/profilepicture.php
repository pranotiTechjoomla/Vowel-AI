<?php
/**
 * @package Com.Api
 * @subpackageusers
 * @copyright Copyright (C) 2009-2023 Techjoomla, Techjoomla Pvt. Ltd. All rights reserved.
 * @license GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access.
defined('_JEXEC') or die();

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

/**
 * Change Profile Picture Api.
 *
 * @packageCom.Api
 *
 * @since2.0
 */
class UsersApiResourceProfilepicture extends ApiResource
{
	/**
	 * Function to upadte the profile picture
	 *
	 * @return object|void success. raise error on failure.
	 *
	 * @since 2.0
	 */
	public function post()
	{
		$app = Factory::getApplication();
		$file= Factory::getApplication()->input->files->get('profile_pic');
		$userIdentifier = Factory::getUser()->id;
		$formData = $app->input->getArray();

		// Store errors here
		$errors = [];
		$currentDirectory = getcwd();
		$uploadDirectory = "/images/profile_images/";

		// Check file is uploaded or not
		if (empty($file['name']))
		{
			$errors[] = Text::_('PLG_API_USERS_PROFILE_PICTURE_FILE_EMPTY');

			ApiError::raiseError("400", implode("\n", $errors));

			return;
		}

		// These will be the only file extensions allowed
		$fileExtensionsAllowed = ['jpeg','jpg','png'];

		// Uploaded file details
		$fileName = $file['name'];
		$fileSize = $file['size'];
		$fileTmpName= $file['tmp_name'];
		$fileType = $file['type'];
		$fileNameDetails = explode('.',$fileName);
		$fileExtension = strtolower(end(explode('.',$fileName)));
		$newFileName = $this->clean($fileNameDetails[0] . '_' . time()) . '.' . $fileNameDetails[1];
		$uploadPath = $currentDirectory . $uploadDirectory . basename($newFileName);

		// Check the file extension
		if (! in_array($fileExtension, $fileExtensionsAllowed))
		{
			$errors[] = Text::_('PLG_API_USERS_PROFILE_PICTURE_FILE_EXTENSION_NOT_ALLOWED');
		}

		// Check the File Size
		if ($fileSize > 20000000) {
			$errors[] = Text::_('PLG_API_USERS_PROFILE_PICTURE_SIZE_EXCLUDED');
		}

		// Upload the file
		if (empty($errors))
		{
			// Check already added profile pircure & delete the record & file
			$db = Factory::getDbo();
			$query = $db->getQuery(true);

			// Get the profile image field id
			$query->select('id');
			$query->from('#__fields');
			$query->where('name = "profile-image"');
			$db->setQuery((string)$query);
			$fieldId = $db->loadResult();

			if ($fieldId)
			{
				// Check exsiting record for profile picture
				$query = $db->getQuery(true);
				$query->select('value');
				$query->from('#__fields_values');
				$query->where('field_id = ' . $fieldId);
				$query->where('item_id = ' . $userIdentifier);
				$db->setQuery((string)$query);
				$existingImg = $db->loadResult();

				// Upload file
				$didUpload = move_uploaded_file($fileTmpName, $uploadPath);

				if (!empty($existingImg))
				{
					// delete the existing file
					$getExistingImageName = basename($existingImg);
					unlink($currentDirectory . '/images/profile_images/' . $getExistingImageName);

					// Deleting the existing record as it is a reset
					$query = $db->getQuery(true);
					$query->delete($query->qn('#__fields_values'))
						->where($query->qn('item_id') . ' = ' . $userIdentifier)
						->where($query->qn('field_id') . ' = ' . $fieldId);
					$db->setQuery($query)->execute();
				}

				if ($didUpload)
				{
					chmod($uploadPath,0755);
					// Insert profile picture record if file uploaded successfully
					$newObj = new stdClass;
					$newObj->field_id = (int) $fieldId;
					$newObj->item_id  = $userIdentifier;
					$newObj->value  = JUri::root() . 'images/profile_images/' . basename($newFileName);
					$dbProfilePictureId = $db->insertObject('#__fields_values', $newObj);

					if ($dbProfilePictureId)
					{
						$response->userId = $userIdentifier;
						$response->message = Text::_('PLG_API_USERS_PROFILE_PICTURE_MSG_FILE_UPLOAD_SUCCESS');

					}
					else
					{
						$response->message = Text::_('PLG_API_USERS_PROFILE_PICTURE_MSG_FILE_UPLOAD_ERROR');
					}
				}
				else
				{
					$response->message = Text::_('PLG_API_USERS_PROFILE_PICTURE_MSG_FILE_UPLOAD_ERROR');
				}
			}

			$this->plugin->setResponse($response);
		}
		else
		{
			ApiError::raiseError("400", implode("\n", $errors));

			return;
		}
	}

	/**
	 * Function to clean the string
	 *
	 * @return string success.
	 *
	 * @since 2.0
	 */
	function clean($string)
	{
		// Replaces all spaces with hyphens.
		$string = str_replace(' ', '-', $string);

		// Removes special chars.
		return preg_replace('/[^A-Za-z0-9\-]/', '', $string);
	}
}
