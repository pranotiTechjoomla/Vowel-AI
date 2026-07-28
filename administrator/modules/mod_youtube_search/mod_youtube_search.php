<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  mod_version
 *
 * @copyright   Copyright (C) 2005 - 2016 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
*/

defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
 
require_once __DIR__ . '/helper.php';
 
$searchQuery = Factory::getApplication()->input->get('search_query', '', 'string');
$additionalKeywords = Factory::getApplication()->input->get('additional_keywords', '', 'string');
$date = Factory::getApplication()->input->get('date', '', 'date');
$levelOption = Factory::getApplication()->input->get('level_option', '', 'string');
$videoDurationOption = Factory::getApplication()->input->get('video_duration', '', 'string');
$apiKey = $params->get('api_key', '');
$formatedDate = '';

if(!empty($date))
{
    $formatedDate = HTMLHelper::date($date, Text::_('Y-m-d'), true);
}

$searchParameters = (object) [
    'searchQuery' => $searchQuery,
    'additionalKeywords' => $additionalKeywords,
    'date' => $formatedDate,
    'levelOption' => $levelOption,
    'videoDurationOption' => $videoDurationOption,
    'apiKey' => $apiKey
];

if(!empty($searchQuery))
{
    $videos = ModYoutubeSearchHelper::searchVideos($searchParameters);
}

require JModuleHelper::getLayoutPath('mod_youtube_search');
?>
 