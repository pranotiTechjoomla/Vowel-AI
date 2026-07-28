<?php
/**
 * @package     TJLms
 * @subpackage  com_shika
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2021 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// Make sure this is being called from the command line

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (PHP_SAPI !== 'cli')
{
	die('This is a command line only application.');
}

const _JEXEC = 1;

if (file_exists(dirname(__DIR__) . '/defines.php'))
{
	require_once dirname(__DIR__) . '/defines.php';
}

if (!defined('_JDEFINES'))
{
	define('JPATH_BASE', dirname(__DIR__));
	require_once JPATH_BASE . '/includes/defines.php';
	require_once JPATH_BASE . '/includes/framework.php';
}

require_once JPATH_LIBRARIES . '/import.legacy.php';
require_once JPATH_LIBRARIES . '/cms.php';
require_once JPATH_CONFIGURATION . '/configuration.php';

jimport('joomla.application.cli');
ini_set('display_errors', 'On');

jimport('joomla.application.component.model');
jimport('joomla.application.component.view');
jimport('joomla.application.component.modellist');

jimport('joomla.log.log');

use Joomla\CMS\Log\Log;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Table\Table;
use Joomla\CMS\Access\Rules;
use Joomla\Registry\Registry;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Filesystem\File;
use Joomla\Utilities\ArrayHelper;
use Joomla\CMS\MVC\Model\ListModel;
use Joomla\CMS\Filter\OutputFilter;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Application\CliApplication;

/**
 * A command-line cron job to expire the certificates & archive the corresponding lesson attempts.
 *
 * @since  1.4.0
 */
class BoxappMigration extends CliApplication
{
	public static $logger = false;

	/**
	 * Entry point for CLI script
	 *
	 * @return  void
	 *
	 * @since   1.4.0
	 */
	public function execute()
	{
		JLoader::import('plugins.tjdocument.boxapi3.classes.boxapi', JPATH_SITE);

		$boxapi = new BoxApi;
		$access_token = $boxapi->createJWTToken();

		$db    = JFactory::getDBO();
		$query = $db->getQuery(true);
		$query->select('*');
		$query->from($db->quoteName('#__tjlms_media') . ' as m');
		$query->where($db->quoteName('m.sub_format') . ' = "boxapi2.upload"');

		$db->setQuery($query);
		$mediaObj = $db->loadObjectList();

		$fileCount = count($mediaObj);

		$this->out('Total Files:' . $fileCount);
		$this->out('==================================');

		foreach ($mediaObj as $key => $media)
		{
			$filepath = JPATH_SITE . $media->path . $media->source;

			$fileNo = $key + 1;

			$this->out('Count: ' . $fileNo . '/' . $fileCount);
			$this->out('File Name: ' . $media->source);

			if (file_exists($filepath))
			{
				$curl = curl_init();

				curl_setopt_array($curl, array(
					CURLOPT_URL => "https://upload.box.com/api/2.0/files/content",
					CURLOPT_RETURNTRANSFER => true,
					CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
					CURLOPT_CUSTOMREQUEST => "POST",
					CURLOPT_POSTFIELDS => array('attributes' => '{"name":"' . $media->source . '", "parent": {"id": "0"}}', 'file' => new CURLFILE($filepath)),
					CURLOPT_HTTPHEADER => array(
					"Authorization: Bearer " . $access_token,
				)));

				$response = curl_exec($curl);
				curl_close($curl);

				$result = json_decode($response, true);

				if ($result)
				{
					if ($result && !empty($result['entries'][0]['id']))
					{
						$document_id = $result['entries'][0]['id'];

						$db = JFactory::getDbo();

						$query = $db->getQuery(true);

						$this->out('Box Document Id: ' . $document_id);
						$this->out('Successfully uploaded.');
						$this->out('=========================================');

						$object['document_id'] = $document_id;
						$object['res'] = 1;
						$params = json_encode($object);

						// Fields to update.
						$fields = array(
							$db->quoteName('params') . " = '" . $params . "'",
						);

						// Conditions for which records should be updated.
						$conditions = array(
							$db->quoteName('id') . ' = ' . $media->id,
							$db->quoteName('sub_format') . ' = "boxapi2.upload"',
						);

						$query->update($db->quoteName('#__tjlms_media'))->set($fields)->where($conditions);

						$message = $query->dump();

						$this->addLog($message, 'info');
					}
				}
			}
			else
			{
				$this->out('File is not exist');
			}
		}
	}

	/**
	 * Method to add log
	 *
	 * @param   STRING  $message  Message to log
	 * @param   STRING  $type     Message type
	 *
	 * @return  string  The field input markup.
	 *
	 * @since   1.0.0
	 */
	public function addLog($message, $type = 'info')
	{
		if (!self::$logger)
		{
			$filename = "boxapp_migration_" . date("Y-m-d_H-i", time());
			self::$logger = true;
			JLog::addLogger(array('text_file' => $filename . '.log', 'text_entry_format' => '{MESSAGE}'), JLog::ALL, array('boxapp'));
		}

		$logType = JLog::INFO;

		if ($type == 'error')
		{
			$logType = JLog::ERROR;
		}
		elseif ($type == 'warning')
		{
			$logType = JLog::WARNING;
		}

		JLog::add($message, JLog::INFO, 'boxapp');
	}
}

JApplicationCli::getInstance('BoxappMigration')->execute();
