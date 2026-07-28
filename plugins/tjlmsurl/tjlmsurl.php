<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  Api.tjlmsurl
 *
 * @copyright   Copyright (C) 2009 - 2019 Techjoomla. All rights reserved.
 * @license     http:/www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */

// No direct access
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Plugin\CMSPlugin;

/**
 * Class for Tjlmsurl Api Plugin
 *
 * @since  1.0.0
 */
class PlgApiTjlmsurl extends ApiPlugin
{
	/**
	 * Load the language file on instantiation.
	 *
	 * @var    boolean
	 *
	 * @since  3.2.11
	 */
	protected $autoloadLanguage = true;

	/**
	 * Constructor
	 *
	 * @param   string  &$subject  The name of the Plugin group.
	 * @param   array   $config    Config params array.
	 *
	 * @since  3.0
	 */
	public function __construct(&$subject, $config = array())
	{
		parent::__construct($subject, $config = array());

		ApiResource::addIncludePath(dirname(__FILE__) . '/tjlmsurl');

		$this->setResourceAccess('tjlmsurls', 'public', 'get');
	}
}
