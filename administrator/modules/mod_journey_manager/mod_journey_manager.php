<?php
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

require_once __DIR__ . '/helper.php';

$helper = new ModJourneyManagerHelper();

$app = Factory::getApplication();

$availableCourses = $helper->getAvailableCourses();
$existingJourneys = $helper->getExistingJourneys();
$journeys = $helper->getJourneys();
$users = $helper->getUsers();
$userGroups     = ModJourneyManagerHelper::getUserGroupsList();
$tokenName      = Session::getFormToken();

$assetBase = Uri::base(true) . '/modules/mod_journey_manager/media';
$mediaPath = JPATH_ADMINISTRATOR . '/modules/mod_journey_manager/media';
$cssVer = is_file($mediaPath . '/css/default.css') ? (string) filemtime($mediaPath . '/css/default.css') : '1';
$jsVer = is_file($mediaPath . '/js/default.js') ? (string) filemtime($mediaPath . '/js/default.js') : '1';

$document = $app->getDocument();
$document->addStyleSheet($assetBase . '/css/default.css?v=' . $cssVer);
$document->addScript($assetBase . '/js/default.js?v=' . $jsVer);

require ModuleHelper::getLayoutPath('mod_journey_manager', 'default');
