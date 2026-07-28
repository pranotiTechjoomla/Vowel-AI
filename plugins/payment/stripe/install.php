<?php
/**
 *  @copyright  Copyright (c) 2009-2013 FasterJoomla. All rights reserved.
 *  @license    GNU General Public License version 2, or later
 */

defined('_JEXEC') or die;


// http://docs.joomla.org/J2.5:Managing_Component_Updates_%28Script.php%29
class PlgPaymentStripeInstallerScript
{
	private static $oldFolders = array(
		'lib6-4', 
		'lib6-17', 
		'lib6-19', 
		'lib6-28', 
		'lib6-43', 
		'lib7-3', 
		'lib7-14-2',
		'lib7-27-1',
		'lib7-65-0',
		'lib7-77-0',
		'7-36-1');

	function postflight( $type, $parent ) {
		$manifest = JPATH_SITE.'/plugins/payment/stripe/stripe.xml';
		// let's see if the plugin is really installed:
				// the manifest contains the string:
				// <version>1.8.6</version>
		if (file_exists($manifest)) {
		
			if ( ($type == 'install' || $type == 'update') ) {
				$numberDeleted = $this->deleteFiles();
				if ($numberDeleted > 0) {
					$app->enqueueMessage('Stripe Payment: deleted '.$numberDeleted . ' old libraries');
				}
			}
			if ( $type == 'update' ) {
				$this->startUpdatePluginConfig('stripe', 'payment', $type);
			}
		}

		$this->startEnablePlugin('stripe', 'payment', $type);
		return true;
	}

	/**
	 * Delete old library folders we no longer need
	 *
	 * @return void
	 */
	function deleteFiles() {
		$ddeleted = 0;
		
		foreach(self::$oldFolders as $folder) {
			$folderPath = JPATH_SITE.'/plugins/payment/stripe/'.$folder ;
			if (\file_exists($folderPath)) {
				$ddeleted += $this->rrmdir($folderPath);
			}
		}
		return $ddeleted;
	}


	/**
	 * Recursively remove folder
	 * see http://www.php.net/rmdir
	 *
	 * @param [type] $dir
	 * @return void
	 */
	function rrmdir($dir) {
		$deletedItems = 0;
    if (\is_dir($dir)) {
      $objects = \scandir($dir);
      foreach ($objects as $object) {
        if ($object != "." && $object != "..") {
          if (\is_dir($dir."/".$object))
            $deletedItems += $this->rrmdir($dir."/".$object);
          else {
						$deletedItems += 1;
						\unlink($dir."/".$object);
					}
        }
      }
      \rmdir($dir);
			return $deletedItems;
    }
  }

	function startEnablePlugin($pluginName, $pluginFolder, $type) {
		$manifest = JPATH_SITE.'/plugins/payment/stripe/stripe.xml';
		$app = JFactory::getApplication();
			// let's see if the plugin is really installed:
				// the manifest contains the string:
				// <version>1.8.6</version>

		if (file_exists($manifest)) {
			if ( ($type == 'install') ) {
					return $this->enablePlugin($pluginName, $pluginFolder);
			} else if ( ($type == 'update') ) {
					return true; 
			}
		} else {
			$app->enqueueMessage("Plugin Stripe Payment not found");
			return false;
		}
	}

	

	/** 
	 * Loads the plugin from the db and returns is 
	 * as an object that can be updated later by
	 * savePlugin
	 */
	function loadPlugin($pluginName, $pluginFolder) {
		$app = JFactory::getApplication();
		$db = JFactory::getDbo();
		$query = "select * FROM `#__extensions`
			WHERE `type`='plugin' and `folder`='$pluginFolder' and `element`='$pluginName'";

		$currentPlugin = $db->setQuery($query)->loadObject();
		if (!$currentPlugin) {
			$app->enqueueMessage("The plugin $pluginName was not found", 'error');
		}
		return $currentPlugin;
	}
		/** 
	 * Save the plugin to the db
	 */
	function savePlugin($currentPlugin, $pluginName, $pluginFolder) {
		$app = JFactory::getApplication();
		$db = JFactory::getDbo();
		$resultUpdate = $db->updateObject('#__extensions', $currentPlugin, ['extension_id']);
		if ($resultUpdate) {
			$app->enqueueMessage(sprintf("The plugin %s is now enabled", $pluginName), 'message');
		} else {
			$app->enqueueMessage(sprintf("Could not enable the plugin, please do it manually", $pluginName), 'warning');
		}
	}

	function enablePlugin($pluginName, $pluginFolder) {
		$currentPlugin = $this->loadPlugin($pluginName, $pluginFolder);
		if (!$currentPlugin) {
			return false;
		}
		$currentPlugin->enabled = 1;
		$this->savePlugin($currentPlugin, $pluginName, $pluginFolder);
	}


	/**
	 * Update the configuration in case 
	 * of migration from 3.* to 3.7
	 * params->loadStripeLibraryPagesFilter text => menuitem
	 *
	 * @param [type] $pluginName
	 * @param [type] $pluginFolder
	 * @return void
	 */
	function startUpdatePluginConfig($pluginName, $pluginFolder) {
		$currentPlugin = $this->loadPlugin($pluginName, $pluginFolder);
		if (!$currentPlugin) {
			return false;
		}
		try {
			$params = json_decode($currentPlugin->params);
		if (isset($params->loadStripeLibraryPagesFilter)) {
		
				$pageFilter = $params->loadStripeLibraryPagesFilter;
				if (is_string($pageFilter)) {
					if (!empty($pageFilter)) {
						$params->loadStripeLibraryPagesFilter = explode(',',$pageFilter);
						$currentPlugin->params = json_encode($params);
						error_log( 'Configuration params updated');
						$this->savePlugin($currentPlugin, $pluginName, $pluginFolder);
					}
				}				
			}
			
		}	catch (Exception $e) {
			error_log('ERROR Update Config: '.$e);
		}		
	}	
}
