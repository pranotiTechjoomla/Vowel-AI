<?php
/**
 * @package    Com.TjDashboard
 *
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (C) 2009 - 2018 Techjoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access
defined('_JEXEC') or die;

jimport('joomla.filesystem.folder');
jimport('joomla.filesystem.file');
jimport('joomla.application.component.controller');

if (! defined('DS'))
{
	define('DS', DIRECTORY_SEPARATOR);
}

/**
 * TjDashboard Installer
 *
 * @since  1.0.0
 */
class Pkg_VoweltemplateInstallerScript
{
	private $installationQueue = array(
									'modules' => array('site' => array(),
												'admin' => array(
																'coursegraph' => array('middle-left-content', 1, 0),
																'logoutlink' => array('header-left-menu', 1, 0),
																'tjdashboard' => array('middle-right-content', 1, 0),
																'title' => array('header-right-menu', 1, 0)
																)
														)
											);

	protected $deprecatedFiles = array(
						'files'   => array(),
						'folders' => array()
					);

	/**
	 * method to run before an install/update/uninstall method
	 *
	 * @param   JInstaller  $type    type
	 * @param   JInstaller  $parent  parent
	 *
	 * @return void
	 */
	public function preflight($type, $parent)
	{
	}

	/**
	 * method to install the component
	 *
	 * @param   JInstaller  $parent  parent
	 *
	 * @return  void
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
	 * @return  void
	 */
	public function postflight($type, $parent)
	{
		// Install subextensions
		$status = $this->installSubextensions($parent);
		$this->removeFilesAndFolders($this->deprecatedFiles);
		$this->addVowelAdminMenus();
		$this->addCustomHtmlModules();
	}

	/**
	 * Installs subextensions (modules, plugins) bundled with the main extension
	 *
	 * @param   JInstaller  $parent  parent
	 *
	 * @return  JObject The subextension installation status
	 */
	private function installSubextensions($parent)
	{
		$src = $parent->getParent()->getPath('source');

		$db  = JFactory::getDbo();

		$status          = new JObject;
		$status->plugins = array();

		// Modules installation
		if (count($this->installationQueue['modules']))
		{
			foreach ($this->installationQueue['modules'] as $folder => $modules)
			{
				if (count($modules))
				{
					foreach ($modules as $module => $modulePreferences)
					{
						// Was the module already installed?
						$sql = $db->getQuery(true)->select('COUNT(*)')->from('#__modules')->where($db->qn('module') . ' = ' . $db->q('mod_' . $module));
						$db->setQuery($sql);

						$count = $db->loadResult();

						// If($count)
						{
							$query = $db->getQuery(true);
							$query->select('published')->from($db->qn('#__modules'))->where($db->qn('module') . ' = ' . $db->q('mod_' . $module));
							$db->setQuery($query);
							$checkifpublished = $db->loadColumn();

							$mod_published  = 0;

							if (in_array('1', $checkifpublished))
							{
								$mod_published = 1;
							}

							$status->modules[] = array(
							'name' => $module,
							'client' => $folder,
							'status' => $modulePreferences[1]
							);
						}

						// Modify where it's published and its published state
						// If (!$count)
						{
							// A. Position and state
							list($modulePosition, $modulePublished, $moduleshowtitle) = $modulePreferences;

							if ($modulePosition == 'cpanel')
							{
								$modulePosition = 'icon';
							}

							$sql = $db->getQuery(true)->update($db->qn('#__modules'))
							->set($db->qn('position') . ' = ' . $db->q($modulePosition))
							->set($db->qn('showtitle') . ' = ' . $db->q($moduleshowtitle))
							->where($db->qn('module') . ' = ' . $db->q('mod_' . $module));

							if ($modulePublished)
							{
								$sql->set($db->qn('published') . ' = ' . $db->q('1'));
							}

							$db->setQuery($sql);
							$db->query();

							// B. Change the ordering of back-end modules to 1 + max ordering
							if ($folder == 'admin')
							{
								$query = $db->getQuery(true);
								$query->select('MAX(' . $db->qn('ordering') . ')')->from($db->qn('#__modules'))->where($db->qn('position') . '=' . $db->q($modulePosition));
								$db->setQuery($query);
								$position = $db->loadResult();
								$position++;

								$query = $db->getQuery(true);
								$query->update($db->qn('#__modules'))
								->set($db->qn('ordering') . ' = ' . $db->q($position))
								->where($db->qn('module') . ' = ' . $db->q('mod_' . $module));
								$db->setQuery($query);
								$db->query();
							}

							// C. Link to all pages
							$query = $db->getQuery(true);
							$query->select('id')->from($db->qn('#__modules'))->where($db->qn('module') . ' = ' . $db->q('mod_' . $module));
							$db->setQuery($query);
							$moduleid = $db->loadResult();

							$query = $db->getQuery(true);
							$query->select('*')->from($db->qn('#__modules_menu'))->where($db->qn('moduleid') . ' = ' . $db->q($moduleid));
							$db->setQuery($query);
							$assignments = $db->loadObjectList();
							$isAssigned  = !empty($assignments);

							if (!$isAssigned)
							{
								$o = (object) array(
									'moduleid' => $moduleid,
									'menuid' => 0
								);
								$db->insertObject('#__modules_menu', $o);
							}
						}
					}
				}
			}
		}

		return $status;
	}

	/**
	 * Uninstalls subextensions (modules, plugins) bundled with the main extension
	 *
	 * @param   JInstaller  $parent  parent
	 *
	 * @return  JObject The subextension uninstallation status
	 */
	private function uninstallSubextensions($parent)
	{
		jimport('joomla.installer.installer');

		$db = JFactory::getDBO();

		$status          = new JObject;
		$status->modules = array();
		$status->plugins = array();

		$src = $parent->getParent()->getPath('source');

		// Plugins uninstallation
		if (count($this->uninstallQueue['plugins']))
		{
			foreach ($this->uninstallQueue['plugins'] as $folder => $plugins)
			{
				if (count($plugins))
				{
					foreach ($plugins as $plugin => $published)
					{
						$sql = $db->getQuery(true)->select($db->qn('extension_id'))
						->from($db->qn('#__extensions'))
						->where($db->qn('type') . ' = ' . $db->q('plugin'))
						->where($db->qn('element') . ' = ' . $db->q($plugin))
						->where($db->qn('folder') . ' = ' . $db->q($folder));
						$db->setQuery($sql);

						$id = $db->loadResult();

						if ($id)
						{
							$installer         = new JInstaller;
							$result            = $installer->uninstall('plugin', $id);
							$status->plugins[] = array(
								'name' => 'plg_' . $plugin,
								'group' => $folder,
								'result' => $result
							);
						}
					}
				}
			}
		}

		return $status;
	}

	/**
	 * renderPostUninstallation
	 *
	 * @param   STRING  $status  status of installed extensions
	 * @param   ARRAY   $parent  parent item
	 *
	 * @return  void
	 *
	 * @since  1.0.0
	 */
	private function renderPostUninstallation($status, $parent)
	{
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
		// Uninstall subextensions
		$status = $this->uninstallSubextensions($parent);

		// Show the post-uninstallation page
		$this->renderPostUninstallation($status, $parent);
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
	}

	/**
	 * Removes obsolete files and folders
	 *
	 * @param   array  $removeList  The files and directories to remove
	 *
	 * @return  void
	 *
	 * @since   1.1.0
	 */
	protected function removeFilesAndFolders($removeList)
	{
		if (!empty($removeList['files']) && count($removeList['files']))
		{
			foreach ($removeList['files'] as $file)
			{
				$file = JPATH_ROOT . '/' . $file;

				if (!JFile::exists($file))
				{
					continue;
				}

				JFile::delete($file);
			}
		}

		if (!empty($removeList['folders']) && count($removeList['folders']))
		{
			foreach ($removeList['folders'] as $folder)
			{
				$folder = JPATH_ROOT . '/' . $folder;

				if (!JFolder::exists($folder))
				{
					continue;
				}

				JFolder::delete($folder);
			}
		}
	}

	/**
	 * Add menu links
	 *
	 * @return  1
	 */
	public function addVowelAdminMenus()
	{
		$menuJson = JFile::read(JPATH_ADMINISTRATOR . '/templates/vowel/menu.json');
		$menusTypes = json_decode($menuJson);

		foreach ($menusTypes as $menuType)
		{
			$menuTypeTable = JTable::getInstance('MenuType', 'JTable');
			$menuTypeTable->load(array('menutype' => $menuType->menutype));

			if (!$menuTypeTable->id)
			{
				$menuTypeTable->title = $menuType->title;
				$menuTypeTable->menutype = $menuType->menutype;
				$menuTypeTable->description = $menuType->description;
				$menuTypeTable->client_id = 1;
				$menuTypeTable->store();
			}

			$itemsMenuType = $menuTypeTable->menutype;

			$db = JFactory::getDBo();

			// Create module for the menu
			$query = $db->getQuery(true)
				->select($db->quoteName('id'))
				->from($db->quoteName('#__modules'))
				->where($db->quoteName('module') . ' = ' . $db->quote('mod_menu'))
				->where($db->quoteName('params') . " LIKE '%menutype\":" . "\"" . $itemsMenuType . "%'");
			$db ->setQuery($query);

			if (!$db->loadResult())
			{
				// Save uploaded image.
				require_once JPATH_ADMINISTRATOR . "/components/com_modules/models/module.php";

				$moduleModel  = new ModulesModelModule;
				$moduleData = array();
				$moduleData['title'] = $menuType->title;
				$moduleData['position'] = $menuType->position;
				$moduleData['access'] = $menuType->access;
				$moduleData['published'] = $menuType->published;
				$moduleData['module'] = "mod_menu";
				$moduleData['client_id'] = 1;
				$moduleData['showtitle'] = 0;
				$moduleData['language'] = "*";
				$moduleData['params'] = array("menutype" => $itemsMenuType, "preset" => "joomla", "check" => 0, "layout" => " _:default");
				$moduleModel->save($moduleData);
			}

			// Add menu items for the menu
			foreach ($menuType->menuItems as $index => $menuItem)
			{
				unset($menuItem->alias);
				$menuItem->component_id = 0;
				$menuItem->menutype = $itemsMenuType;

				if ($menuItem->type == "component")
				{
					$component    = JComponentHelper::getComponent($menuItem->component);

					if (is_object($component) && isset($component->id))
					{
						$menuItem->component_id = $component->id;
					}

					unset($menuItem->component);
				}

				$menuItem->parent_id = 1;

				if (isset($menuItem->parent_alias))
				{
					$parentmenuTable = JTable::getInstance('Menu', 'JTable');
					$parentmenuTable->load(array('alias' => $menuItem->parent_alias, 'client_id' => $menuItem->client_id));

					if ($parentmenuTable->id)
					{
						$menuItem->parent_id = $parentmenuTable->id;
					}

					unset($menuItem->parent_alias);
				}

				$menuTable = JTable::getInstance('Menu', 'JTable');
				$menuTable->setLocation($menuItem->parent_id, 'last-child');
				$menuTable->bind((array) $menuItem);
				$menuTable->store();
			}
		}

		return true;
	}

	/**
	 * Add custom modules
	 *
	 * @return  1
	 */
	public function addCustomHtmlModules()
	{
		$temp = JFile::read(JPATH_ADMINISTRATOR . '/templates/vowel/customModules.json');
		$modulesJson = json_decode($temp);

		foreach ($modulesJson as $moduleObj)
		{
			$moduleTable = JTable::getInstance('Module', 'JTable');
			$moduleTable->load(array("title" => $moduleObj->title, "position" => $moduleObj->position, "module" => "mod_custom"));

			if (!$moduleTable->id)
			{
				// Save uploaded image.
				require_once JPATH_ADMINISTRATOR . "/components/com_modules/models/module.php";

				$moduleModel  = new ModulesModelModule;
				$moduleData = array();
				$moduleData['title'] = $moduleObj->title;
				$moduleData['content'] = $moduleObj->content;
				$moduleData['position'] = $moduleObj->position;
				$moduleData['access'] = $moduleObj->access;
				$moduleData['published'] = "1";
				$moduleData['module'] = "mod_custom";
				$moduleData['client_id'] = 1;
				$moduleData['showtitle'] = 0;
				$moduleData['language'] = "*";
				$moduleData['params'] = array("prepare_content" => 1, "preset" => "joomla", "cache" => 1,
				"layout" => " _:default", "moduleclass_sfx" => " menu-bar-right", "style" => "System-xhtml");
				$moduleModel->save($moduleData);
			}
		}

		$db = JFactory::getDBo();

		// Disable Cpanel modules
		$query = $db->getQuery(true)
			->update($db->quoteName('#__modules'))
			->set($db->quoteName('published') . "= 0")
			->where($db->quoteName('position') . "= 'cpanel'");
		$db->setQuery($query);
		$db->execute();

		return true;
	}
}
