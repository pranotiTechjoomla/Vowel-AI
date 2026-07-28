<?php
/**
 * @version    SVN: <svn_id>
 * @package    Com_Multiagency
 * @copyright  Copyright (C) 2005 - 2020. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access
defined('_JEXEC') or die;

use Joomla\CMS\Table\Table;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

jimport('joomla.filesystem.folder');
jimport('joomla.filesystem.file');
jimport('joomla.application.component.controller');

if (!defined('DS'))
{
	define('DS', '/');
}

/**
 * Multiagency Installer
 *
 * @since  __DEPLOY_VERSION__
 */
class Pkg_MultiagencyInstallerScript
{
	/** @var array The list of extra plugins to install */
	private $oldversion = "";

	private $installation_queue = array(
										'plugins' => array(
															'system' => array(
																			'plg_system_multiagency' => 1
																		),
															'tjreports'=> array(
																			'organizationsenrolmentreport' => 1,
																			'organizationssinglecoursereport' => 1
																		)
															)
										);

	/**
	 * method to run before an install/update/uninstall method
	 *
	 * @param   JInstaller  $type    type
	 * @param   JInstaller  $parent  parent
	 *
	 * @return __DEPLOY_VERSION__
	 */
	public function preflight($type, $parent)
	{
		// Preflight
	}

	/**
	 * method to install the component
	 *
	 * @param   JInstaller  $parent  parent
	 *
	 * @return  __DEPLOY_VERSION__
	 */
	public function install($parent)
	{
		// $parent is the class calling this method
	}

	/**
	 * Runs after install, update or discover_update
	 *
	 * @param   string      $type    install, update or discover_update
	 * @param   JInstaller  $parent  parent
	 *
	 * @return  __DEPLOY_VERSION__
	 */
	public function postflight($type, $parent)
	{
		// Install subextensions
		$status = $this->_installSubextensions($parent);
		$this->installNotificationsTemplates();
		$this->addTjReportsPlugins();
	}

	/**
	 * Execute the tj reports plugin queries
	 *
	 * @return  1
	 */
	public function addTjReportsPlugins()
	{
		BaseDatabaseModel::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_tjreports/models');
		$model     = BaseDatabaseModel::getInstance('Reports', 'TjreportsModel');
		$installed = 0;

		if ($model)
		{
			$installed = $model->addTjReportsPlugins();
		}

		return $installed;
	}

	/**
	 * Installs subextensions (modules, plugins) bundled with the main extension
	 *
	 * @param   JInstaller  $parent  parent
	 *
	 * @return  JObject The subextension installation status
	 */
	private function _installSubextensions($parent)
	{
		$src = $parent->getParent()->getPath('source');
		$db  = JFactory::getDbo();

		$status          = new JObject;
		$status->plugins = array();

		// Plugins installation
		if (count($this->installation_queue['plugins']))
		{
			foreach ($this->installation_queue['plugins'] as $folder => $plugins)
			{
				if (count($plugins))
				{
					foreach ($plugins as $plugin => $published)
					{
						$path = "$src/plugins/$folder/$plugin";

						if (!is_dir($path))
						{
							$path = "$src/plugins/$folder/plg_$plugin";
						}

						if (!is_dir($path))
						{
							$path = "$src/plugins/$plugin";
						}

						if (!is_dir($path))
						{
							$path = "$src/plugins/plg_$plugin";
						}

						if (!is_dir($path))
						{
							continue;
						}

						// Was the plugin already installed?
						$query = $db->getQuery(true)->select('COUNT(*)')
						->from($db->qn('#__extensions'))
						->where('( ' . ($db->qn('name') . ' = ' . $db->q($plugin)) . ' OR ' . ($db->qn('element') . ' = ' . $db->q($plugin)) . ' )')
						->where($db->qn('folder') . ' = ' . $db->q($folder));
						$db->setQuery($query);
						$count = $db->loadResult();

						$installer = new JInstaller;
						$result    = $installer->install($path);

						if ($count)
						{
							// Was the plugin already installed?
							$query = $db->getQuery(true)->select('enabled')
							->from($db->qn('#__extensions'))
							->where('( ' . ($db->qn('name') . ' = ' . $db->q($plugin)) . ' OR ' . ($db->qn('element') . ' = ' . $db->q($plugin)) . ' )')
							->where($db->qn('folder') . ' = ' . $db->q($folder));
							$db->setQuery($query);
							$enabled = $db->loadResult();

							$status->plugins[] = array(
								'name' => $plugin,
								'group' => $folder,
								'result' => $result,
								'status' => $enabled
							);
						}
						else
						{
							$status->plugins[] = array(
								'name' => $plugin,
								'group' => $folder,
								'result' => $result,
								'status' => $published
							);
						}

						if ($published && !$count)
						{
							$query = $db->getQuery(true)
							->update($db->qn('#__extensions'))
							->set($db->qn('enabled') . ' = ' . $db->q('1'))
							->where('( ' . ($db->qn('name') . ' = ' . $db->q($plugin)) . ' OR ' . ($db->qn('element') . ' = ' . $db->q($plugin)) . ' )')
							->where($db->qn('folder') . ' = ' . $db->q($folder));
							$db->setQuery($query);
							$db->query();
						}
					}
				}
			}
		}

		return $status;
	}

	/**
	 * Runs on uninstallation
	 *
	 * @param   JInstaller  $parent  Parent
	 *
	 * @return void
	 *
	 * @since   1.0.0
	 */
	public function uninstall($parent)
	{
		// Uninstall
	}

	/**
	 * method to update the component
	 *
	 * @param   JInstaller  $parent  Parent
	 *
	 * @return void
	 */
	public function update($parent)
	{
		// Update
	}
	
	/**
	 * Installed Notifications Templates
	 *
	 * @return  void
	 */
	public function installNotificationsTemplates()
	{
		jimport('joomla.application.component.model');
		Table::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_tjnotifications/tables');
		BaseDatabaseModel::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_tjnotifications/models');
		$notificationsModel = BaseDatabaseModel::getInstance('Notification', 'TJNotificationsModel');

		$filePath = JPATH_ADMINISTRATOR . '/components/com_multiagency/multiagencyTemplate.json';
		$str      = file_get_contents($filePath);
		$json     = json_decode($str, true);

		$existingKeys = $notificationsModel->getKeys('com_multiagency');

		$replacementTagCount = array ();
		$replacementTagCount = $notificationsModel->getReplacementTagsCount($array['key'], 'com_multiagency');

		if (count($json) != 0)
		{
			foreach ($json as $template => $array)
			{
				// If template doesn't exist then we add notification template.
				if (!in_array($array['key'], $existingKeys))
				{
					$notificationsModel->createTemplates($array);
				}

				// If the number of replacement tags changed then update. Please note that this will not update if tag name is updated in the template JSON
				if (in_array($array['key'], $existingKeys) && isset($array['replacement_tags']) && count($array['replacement_tags']) != $replacementTagCount)
				{
					$notificationsModel->updateReplacementTags($array);
				}
			}
		}
	}
}
