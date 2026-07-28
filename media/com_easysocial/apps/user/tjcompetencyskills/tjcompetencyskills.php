<?php
/**
 * @package     TjCompetency
 * @subpackage  com_tjcompetency
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2021 Techjoomla. All rights reserved.
 * @license     http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */

// No direct access
defined('_JEXEC') or die();

Foundry::import('admin:/includes/apps/apps');

if (!defined('DS'))
{
	define('DS', '/');
}

/**
 * TjCompetency skills app for EasySocial.
 *
 * @version  1.0
 *
 * @since    1.0
 */
class SocialUserAppTjcompetencyskills extends SocialAppItem
{
	/**
	 * [__construct]
	 *
	 * @param   array  $options  [description]
	 */
	public function __construct ($options = array())
	{
		parent::__construct($options);
	}
}
