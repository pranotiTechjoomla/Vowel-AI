<?php
/* ======================================================
 # Limit Active Logins for Joomla! - v1.0.3 (free version)
 # -------------------------------------------------------
 # For Joomla! CMS (v3.x)
 # Author: Web357 (Yiannis Christodoulou)
 # Copyright (©) 2014-2021 Web357. All rights reserved.
 # License: GNU/GPLv3, http://www.gnu.org/licenses/gpl-3.0.html
 # Website: https:/www.web357.com
 # Demo: https://limitactivelogins.web357.com/
 # Support: support@web357.com
 # Last modified: Wednesday 02 June 2021, 11:32:54 AM
 ========================================================= */

defined('_JEXEC') or die;

jimport('joomla.application.component.modellist');

class LimitactiveloginsModelCpanel extends JModelList
{

    /**
	* Constructor.
	*
	* @param   array  $config  An optional associative array of configuration settings.
	*
	* @see        JController
	* @since      1.6
	*/
	public function __construct($config = array())
	{
		parent::__construct($config);
	}

	public function getLatestSessions()
	{
		$db = $this->getDbo();
		JModelLegacy::addIncludePath(JPATH_ROOT . '/administrator/components/com_limitactivelogins/models', 'LimitactiveloginsModel', array('ignore_request' => true));
		$model = JModelLegacy::getInstance('Logs', 'LimitactiveloginsModel', array('ignore_request' => true));
        $model->setState('list.limit', 15);

        $items = array();

        foreach ($model->getItems() as $k => $item)
        {
            $items[$k] = new stdClass;
            $items[$k]->id = htmlspecialchars( $item->id );
            $items[$k]->session_id = htmlspecialchars( $item->session_id );
            $items[$k]->datetime = htmlspecialchars( $item->datetime );
			$items[$k]->user_agent = htmlspecialchars( $item->user_agent );
            $items[$k]->country = htmlspecialchars( $item->country );
            $items[$k]->browser = htmlspecialchars( $item->browser );
            $items[$k]->operating_system = htmlspecialchars( $item->operating_system );
            $items[$k]->ip_address = htmlspecialchars( $item->ip_address );
            $items[$k]->username = htmlspecialchars( $item->username );
            $items[$k]->userid = htmlspecialchars( $item->userid );
        }

        return $items;

		try
		{
			$db->setQuery($query);
			return $db->loadObjectlist();
		}
		catch (RuntimeException $e)
		{
			JError::raiseError(500, $e->getMessage());
		}
	}

}