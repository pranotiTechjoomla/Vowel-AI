<?php
/**
 * @package     TjCompetency
 * @subpackage  com_tjcompetency
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2021 Techjoomla. All rights reserved.
 * @license     http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */

defined('_JEXEC') or die('Unauthorized Access');

use Joomla\CMS\Router\Route;

JLoader::import('components.com_tjcompetency.includes.tjcompetency', JPATH_ADMINISTRATOR);

class TjcompetencyskillsWidgetsProfile extends SocialAppsWidgets
{
	/**
	 * Display user skills on the side bar
	 *
	 * @since	1.0
	 * @access	public
	 */
	public function sidebarBottom($user)
	{
		$params = $this->getParams();

		echo $this->getSkills($user, $params);
	}


	/**
	 * Display the list skills
	 *
	 * @since	1.0
	 * @access	public
	 */
	public function getSkills($user, $params)
	{
		$model = TjCompetency::model("SkillUserMaps", array('ignore_request' => true));
		$model->setState('filter.user_id', $user->id);
		$model->setState('list.limit', $params->get('total', 15));

		$items        = $model->getItems();
		$fetchedItems = count($items);
		$totalItems   = $model->getTotal();

		$skills = '';

		if (!empty($items))
		{
			$title = $params->get('title', 'Acquired Skills');
			$title = $title . ' (' . $totalItems . ')';
			$skills = '<div class="es-side-widget__title" style="margin-top: 15px;"> ' . $title . ' </div>';
			$skills .= '<div class="skills" style="font-size: 16px;">';

			$showScale = $params->get('show_scale', true);

			foreach ($items as $key => $value)
			{
				$skillTitle = $value->skill_title;

				if ($showScale)
				{
					$skillTitle .= ' - ' . $value->scale_title;
				}

				$skills .= '<span class="label label-danger">' . $skillTitle  . '</span><br>';
			}

			$skills .= '</div>';

			if ($totalItems > $fetchedItems)
			{
				// $skillsUrl = Route::_('index.php?option=com_tjcompetency&view=skillusermaps', false);
				// $skills .= '<br><a style="margin-left: 5px; white-space: nowrap;" class="t-text--muted" href="' . $skillsUrl  . '">View All</a>';
			}
		}

		return $skills;
	}
}
