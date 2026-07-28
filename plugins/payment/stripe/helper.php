<?php
/**
 *  @copyright  Copyright (c) 2009-2014 FasterJoomla. All rights reserved.
 *  			Abridged from the standard TechJoomla payment log files
 *  
 *  @license    GNU General Public License version 2, or later
 */
defined( '_JEXEC' ) or die( ';)' );
jimport('joomla.html.html');
jimport( 'joomla.plugin.helper' );

class plgPaymentStripeHelper
{
	/*
	 * $logLevels = [
	 * 	-1 => 'debug',
	 *   0 => 'info',
	 *   1 => 'log',
	 *   2 => 'warn',
	 *   3 => 'error'
	 * ]
	 */
	public static $minLogLevel = 2; // -1 .. 3; production value = 2; assigned in the options.

	public static function Storelog($name,$logdata)
	{
		jimport('joomla.error.log');
		$options = "{DATE}\t{TIME}\t{USER}\t{DESC}";
		$config = new JConfig();

		// note: by default all quick2cart extensions log to /plugins/payment/name/name/com_quick2cart_name.log
		// but I honestly find it obnoxious. Plus, no-one will ever find the logs!
		// we have a logs folder, why not use it?
		
		// fasterjoomla : Joomla logger will automatically create
		// the path: no need to deal with it! Also, let's just save the log 
		// to the root of logs.
		
		$my = JFactory::getUser();     
		try {
		JLog::addLogger(
			array(
				'text_file' => $logdata['JT_CLIENT'].'_'.$name.'.log',
				'text_entry_format' => $options
				// ,				'text_file_path' => $path
			),
			JLog::INFO,
			$logdata['JT_CLIENT']
		);

		$logEntry = new JLogEntry('Transaction added', JLog::INFO, $logdata['JT_CLIENT']);
		$logEntry->user= $my->name.'('.$my->id.')';
		$logEntry->desc=json_encode($logdata['raw_data']);

		JLog::add($logEntry);
		} catch (Exception $e) {
			self::log('Could not log to '.$path);
			self::log('LOG message: '.json_encode($logdata['raw_data']));
		}
	}

	public static function debug($message) {
		self::logBase(-1, $message);
	}
	public static function info($message) {
		self::logBase(0, $message);
	}
	public static function log($message) {
		self::logBase(1, $message);
	}
	public static function warn($message) {
		self::logBase(2, $message);
	}
	public static function warning($message) {
		self::logBase(2, $message);
	}
	public static function error($message) {
		self::logBase(3, $message);
	}
	public static function logBase($level, $message) {
		if ($level >= self::$minLogLevel) {
			error_log($message);
		}
	}

	public static function isAdmin() {
		$user = JFactory::getUser();
		if ($user->guest) {
			{return false;}
		} else {
			$groups =$user->getAuthorisedGroups();
			if(in_array('7',$groups)||in_array('8',$groups)) {
				return true;
			} else  {
				return false;
			}
		}
	}


  /**
   * create and retrieve the folder, and ensure it is possible to write in it.
   * Then protect it with an .htaccess and an index.html
   *
   * @param [type] $folderPath
   * @return void
   */
  public static function getFolderInfo($folderPath) {
    $folderInfo = new \stdClass();
    $folderInfo->path = $folderPath;
    $folderInfo->exists = false;
    $folderInfo->canWrite = false;

    @\mkdir($folderPath,0755);

    if (\file_exists($folderPath)) {
      $folderInfo->exists = true;
      $folderInfo->permissions = substr(sprintf('%o', fileperms($folderInfo->path)), -4);
      // try writing and deleting a file in this folder:
      $filename = rtrim($folderPath,'/').'/stripeTemp_'.sprintf('%x',rand(0,1000000));
      if (@file_put_contents($filename,$folderPath)) {
        if (@\file_get_contents($filename)===$folderPath) {
          $folderInfo->canWrite = true;
          @\unlink($filename);
        }
      }
      @file_put_contents($folderInfo->path.'.htaccess','## no access to this folder

# Apache 2.4
<IfModule mod_authz_core.c>
Require all denied
</IfModule>

# Apache 2.2
<IfModule !mod_authz_core.c>
Order Allow,Deny
Deny from all
</IfModule>');
      
      @file_put_contents($folderInfo->path.'index.html','<html/>');
      }
    return $folderInfo;
  }
}
