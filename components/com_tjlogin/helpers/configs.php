<?php

/**
 * @version    CVS: 1.0.0
 * @package    Com_Tjlogin
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (C) 2009 - 2020 Techjoomla. All rights reserved.
 * @license    http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 */
defined('_JEXEC') or die;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Component\ComponentHelper;

JLoader::register(
	'TjloginHelper',
	JPATH_ADMINISTRATOR . DIRECTORY_SEPARATOR . 'components' .
	DIRECTORY_SEPARATOR . 'com_tjlogin' . DIRECTORY_SEPARATOR . 'helpers' . DIRECTORY_SEPARATOR . 'tjlogin.php'
);

use \Joomla\CMS\Factory;
use \Joomla\CMS\MVC\Model\BaseDatabaseModel;

/**
 * Class TjloginFrontendHelper
 *
 * @since  1.6
 */
class TjloginHelpersConfigs
{
	/**
	 * get validate configs
	 *
	 * @return  array
	 */
	private function getAllRegistrationConfigs()
	{
		return array (
			// Valid array
			0 => array('username' => '0', 'phonenumber' => '1', 'email' => '1', 'password' => '1', 'sendOtp' => '1', 'sendEmail' => '1'),
			1 => array('username' => '0', 'phonenumber' => '1', 'email' => '1', 'password' => '1', 'sendOtp' => '1', 'sendEmail' => '0'),
			2 => array('username' => '0', 'phonenumber' => '1', 'email' => '1', 'password' => '1', 'sendOtp' => '0', 'sendEmail' => '1'),
			3 => array('username' => '0', 'phonenumber' => '1', 'email' => '0', 'password' => '1', 'sendOtp' => '1', 'sendEmail' => '0'),

			// Invalid array
			4 => array('username' => '0', 'phonenumber' => '1', 'email' => '2', 'password' => '1', 'sendOtp' => '1', 'sendEmail' => '1'),

			// Valid array
			5 => array('username' => '0', 'phonenumber' => '1', 'email' => '2', 'password' => '1', 'sendOtp' => '1', 'sendEmail' => '0'),
			6 => array('username' => '0', 'phonenumber' => '1', 'email' => '1', 'password' => '0', 'sendOtp' => '1', 'sendEmail' => '1'),
			7 => array('username' => '0', 'phonenumber' => '1', 'email' => '1', 'password' => '0', 'sendOtp' => '1', 'sendEmail' => '0'),
			8 => array('username' => '0', 'phonenumber' => '1', 'email' => '1', 'password' => '0', 'sendOtp' => '0', 'sendEmail' => '1'),
			9 => array('username' => '0', 'phonenumber' => '1', 'email' => '0', 'password' => '0', 'sendOtp' => '1', 'sendEmail' => '0'),
			10 => array('username' => '0', 'phonenumber' => '0', 'email' => '1', 'password' => '1', 'sendOtp' => '0', 'sendEmail' => '1'),
			11 => array('username' => '1', 'phonenumber' => '0', 'email' => '1', 'password' => '1', 'sendOtp' => '0', 'sendEmail' => '1'),

			// Invalid array
			12 => array('username' => '0', 'phonenumber' => '1', 'email' => '2', 'password' => '0', 'sendOtp' => '1', 'sendEmail' => '1'),
			13 => array('username' => '1', 'phonenumber' => '1', 'email' => '1', 'password' => '1', 'sendOtp' => '1', 'sendEmail' => '1'),
			14 => array('username' => '1', 'phonenumber' => '1', 'email' => '1', 'password' => '1', 'sendOtp' => '1', 'sendEmail' => '0'),
			15 => array('username' => '1', 'phonenumber' => '1', 'email' => '1', 'password' => '1', 'sendOtp' => '0', 'sendEmail' => '1'),
			16 => array('username' => '1', 'phonenumber' => '1', 'email' => '1', 'password' => '1', 'sendOtp' => '0', 'sendEmail' => '0'),
			17 => array('username' => '1', 'phonenumber' => '0', 'email' => '1', 'password' => '1', 'sendOtp' => '1', 'sendEmail' => '1'),
			18 => array('username' => '1', 'phonenumber' => '0', 'email' => '1', 'password' => '1', 'sendOtp' => '1', 'sendEmail' => '0'),
			19 => array('username' => '1', 'phonenumber' => '0', 'email' => '1', 'password' => '1', 'sendOtp' => '0', 'sendEmail' => '0'),
			20 => array('username' => '1', 'phonenumber' => '0', 'email' => '0', 'password' => '1', 'sendOtp' => '1', 'sendEmail' => '1'),
			21 => array('username' => '1', 'phonenumber' => '0', 'email' => '0', 'password' => '1', 'sendOtp' => '1', 'sendEmail' => '0'),
			22 => array('username' => '1', 'phonenumber' => '0', 'email' => '0', 'password' => '1', 'sendOtp' => '0', 'sendEmail' => '1'),
			23 => array('username' => '1', 'phonenumber' => '0', 'email' => '0', 'password' => '1', 'sendOtp' => '0', 'sendEmail' => '0'),
			24 => array('username' => '1', 'phonenumber' => '0', 'email' => '0', 'password' => '0', 'sendOtp' => '1', 'sendEmail' => '1'),
			25 => array('username' => '1', 'phonenumber' => '0', 'email' => '0', 'password' => '0', 'sendOtp' => '1', 'sendEmail' => '0'),
			26 => array('username' => '1', 'phonenumber' => '0', 'email' => '0', 'password' => '0', 'sendOtp' => '0', 'sendEmail' => '1'),
			27 => array('username' => '1', 'phonenumber' => '0', 'email' => '0', 'password' => '0', 'sendOtp' => '0', 'sendEmail' => '0'),
			28 => array('username' => '1', 'phonenumber' => '0', 'email' => '2', 'password' => '1', 'sendOtp' => '1', 'sendEmail' => '1'),
			29 => array('username' => '1', 'phonenumber' => '0', 'email' => '2', 'password' => '1', 'sendOtp' => '1', 'sendEmail' => '0'),
			30 => array('username' => '1', 'phonenumber' => '0', 'email' => '2', 'password' => '1', 'sendOtp' => '0', 'sendEmail' => '1'),
			31 => array('username' => '1', 'phonenumber' => '0', 'email' => '2', 'password' => '1', 'sendOtp' => '0', 'sendEmail' => '0'),
			32 => array('username' => '1', 'phonenumber' => '0', 'email' => '2', 'password' => '0', 'sendOtp' => '1', 'sendEmail' => '1'),
			33 => array('username' => '1', 'phonenumber' => '0', 'email' => '2', 'password' => '0', 'sendOtp' => '1', 'sendEmail' => '0'),
			34 => array('username' => '1', 'phonenumber' => '0', 'email' => '2', 'password' => '0', 'sendOtp' => '0', 'sendEmail' => '1'),
			35 => array('username' => '1', 'phonenumber' => '0', 'email' => '2', 'password' => '0', 'sendOtp' => '0', 'sendEmail' => '0'),
			36 => array('username' => '0', 'phonenumber' => '1', 'email' => '1', 'password' => '1', 'sendOtp' => '0', 'sendEmail' => '0'),
			37 => array('username' => '0', 'phonenumber' => '1', 'email' => '0', 'password' => '1', 'sendOtp' => '1', 'sendEmail' => '1'),
			38 => array('username' => '0', 'phonenumber' => '1', 'email' => '0', 'password' => '1', 'sendOtp' => '0', 'sendEmail' => '1'),
			39 => array('username' => '0', 'phonenumber' => '1', 'email' => '0', 'password' => '1', 'sendOtp' => '0', 'sendEmail' => '0'),
			40 => array('username' => '0', 'phonenumber' => '1', 'email' => '2', 'password' => '1', 'sendOtp' => '0', 'sendEmail' => '1'),
			41 => array('username' => '0', 'phonenumber' => '1', 'email' => '2', 'password' => '1', 'sendOtp' => '0', 'sendEmail' => '0'),
			42 => array('username' => '0', 'phonenumber' => '1', 'email' => '1', 'password' => '0', 'sendOtp' => '0', 'sendEmail' => '0'),
			43 => array('username' => '0', 'phonenumber' => '1', 'email' => '0', 'password' => '0', 'sendOtp' => '1', 'sendEmail' => '1'),
			44 => array('username' => '0', 'phonenumber' => '1', 'email' => '0', 'password' => '0', 'sendOtp' => '0', 'sendEmail' => '1'),
			45 => array('username' => '0', 'phonenumber' => '1', 'email' => '0', 'password' => '0', 'sendOtp' => '0', 'sendEmail' => '0'),
			46 => array('username' => '0', 'phonenumber' => '0', 'email' => '1', 'password' => '1', 'sendOtp' => '1', 'sendEmail' => '1'),
			47 => array('username' => '0', 'phonenumber' => '0', 'email' => '1', 'password' => '1', 'sendOtp' => '1', 'sendEmail' => '0'),
			48 => array('username' => '0', 'phonenumber' => '0', 'email' => '1', 'password' => '1', 'sendOtp' => '0', 'sendEmail' => '0'),
			49 => array('username' => '0', 'phonenumber' => '0', 'email' => '0', 'password' => '1', 'sendOtp' => '1', 'sendEmail' => '1'),
			50 => array('username' => '0', 'phonenumber' => '0', 'email' => '0', 'password' => '1', 'sendOtp' => '1', 'sendEmail' => '0'),
			51 => array('username' => '0', 'phonenumber' => '0', 'email' => '0', 'password' => '1', 'sendOtp' => '0', 'sendEmail' => '1'),
			52 => array('username' => '0', 'phonenumber' => '0', 'email' => '0', 'password' => '1', 'sendOtp' => '0', 'sendEmail' => '0'),
			53 => array('username' => '0', 'phonenumber' => '0', 'email' => '2', 'password' => '1', 'sendOtp' => '1', 'sendEmail' => '1'),
			54 => array('username' => '0', 'phonenumber' => '0', 'email' => '2', 'password' => '1', 'sendOtp' => '1', 'sendEmail' => '0'),
			55 => array('username' => '0', 'phonenumber' => '0', 'email' => '2', 'password' => '1', 'sendOtp' => '0', 'sendEmail' => '1'),
			56 => array('username' => '0', 'phonenumber' => '0', 'email' => '2', 'password' => '1', 'sendOtp' => '0', 'sendEmail' => '0'),
			57 => array('username' => '1', 'phonenumber' => '1', 'email' => '2', 'password' => '0', 'sendOtp' => '1', 'sendEmail' => '1'),
			58 => array('username' => '1', 'phonenumber' => '1', 'email' => '2', 'password' => '0', 'sendOtp' => '1', 'sendEmail' => '0'),
			59 => array('username' => '1', 'phonenumber' => '1', 'email' => '2', 'password' => '0', 'sendOtp' => '0', 'sendEmail' => '1'),
			60 => array('username' => '1', 'phonenumber' => '1', 'email' => '2', 'password' => '0', 'sendOtp' => '0', 'sendEmail' => '0'),
			61 => array('username' => '0', 'phonenumber' => '0', 'email' => '1', 'password' => '0', 'sendOtp' => '1', 'sendEmail' => '1'),
			62 => array('username' => '0', 'phonenumber' => '0', 'email' => '1', 'password' => '0', 'sendOtp' => '1', 'sendEmail' => '0'),
			63 => array('username' => '0', 'phonenumber' => '0', 'email' => '1', 'password' => '0', 'sendOtp' => '0', 'sendEmail' => '1'),
			64 => array('username' => '0', 'phonenumber' => '0', 'email' => '1', 'password' => '0', 'sendOtp' => '0', 'sendEmail' => '0'),
			65 => array('username' => '0', 'phonenumber' => '0', 'email' => '0', 'password' => '0', 'sendOtp' => '1', 'sendEmail' => '1'),
			66 => array('username' => '0', 'phonenumber' => '0', 'email' => '0', 'password' => '0', 'sendOtp' => '1', 'sendEmail' => '0'),
			67 => array('username' => '0', 'phonenumber' => '0', 'email' => '0', 'password' => '0', 'sendOtp' => '0', 'sendEmail' => '1'),
			68 => array('username' => '0', 'phonenumber' => '0', 'email' => '0', 'password' => '0', 'sendOtp' => '0', 'sendEmail' => '0'),
			69 => array('username' => '0', 'phonenumber' => '0', 'email' => '2', 'password' => '0', 'sendOtp' => '1', 'sendEmail' => '1'),
			70 => array('username' => '0', 'phonenumber' => '0', 'email' => '2', 'password' => '0', 'sendOtp' => '1', 'sendEmail' => '0'),
			71 => array('username' => '0', 'phonenumber' => '0', 'email' => '2', 'password' => '0', 'sendOtp' => '0', 'sendEmail' => '1'),
			72 => array('username' => '0', 'phonenumber' => '0', 'email' => '2', 'password' => '0', 'sendOtp' => '0', 'sendEmail' => '0'),
			73 => array('username' => '1', 'phonenumber' => '1', 'email' => '0', 'password' => '1', 'sendOtp' => '1', 'sendEmail' => '1'),
			74 => array('username' => '1', 'phonenumber' => '1', 'email' => '0', 'password' => '1', 'sendOtp' => '1', 'sendEmail' => '0'),
			75 => array('username' => '1', 'phonenumber' => '1', 'email' => '0', 'password' => '1', 'sendOtp' => '0', 'sendEmail' => '1'),
			76 => array('username' => '1', 'phonenumber' => '1', 'email' => '0', 'password' => '1', 'sendOtp' => '0', 'sendEmail' => '0'),
			77 => array('username' => '1', 'phonenumber' => '0', 'email' => '1', 'password' => '0', 'sendOtp' => '1', 'sendEmail' => '1'),
			78 => array('username' => '1', 'phonenumber' => '0', 'email' => '1', 'password' => '0', 'sendOtp' => '1', 'sendEmail' => '0'),
			79 => array('username' => '1', 'phonenumber' => '0', 'email' => '1', 'password' => '0', 'sendOtp' => '0', 'sendEmail' => '1'),
			80 => array('username' => '1', 'phonenumber' => '0', 'email' => '1', 'password' => '0', 'sendOtp' => '0', 'sendEmail' => '0'),

			// Valid array
			81 => array('username' => '0', 'phonenumber' => '1', 'email' => '2', 'password' => '0', 'sendOtp' => '1', 'sendEmail' => '0'),

			// Invalid array
			82 => array('username' => '0', 'phonenumber' => '1', 'email' => '2', 'password' => '0', 'sendOtp' => '0', 'sendEmail' => '1'),
			83 => array('username' => '0', 'phonenumber' => '1', 'email' => '2', 'password' => '0', 'sendOtp' => '0', 'sendEmail' => '0'),
			84 => array('username' => '1', 'phonenumber' => '1', 'email' => '2', 'password' => '1', 'sendOtp' => '0', 'sendEmail' => '0'),
			85 => array('username' => '1', 'phonenumber' => '1', 'email' => '2', 'password' => '1', 'sendOtp' => '1', 'sendEmail' => '0'),
			86 => array('username' => '1', 'phonenumber' => '1', 'email' => '2', 'password' => '1', 'sendOtp' => '1', 'sendEmail' => '1'),
			87 => array('username' => '1', 'phonenumber' => '1', 'email' => '2', 'password' => '1', 'sendOtp' => '0', 'sendEmail' => '1'),
			88 => array('username' => '1', 'phonenumber' => '1', 'email' => '1', 'password' => '0', 'sendOtp' => '1', 'sendEmail' => '0')
		);
	}

	/**
	 * get validate registration config
	 * it's work on getAllRegistrationConfigs this function result.
	 * eg. getAllRegistrationConfigs() this function 1 index value are valid configs then it 1.
	 *
	 * @return  array
	 */
	private function getValidRegistrationConfigs()
	{
		// 0 means Invalid and 1 means Valid
		return array (
			0 => 1, 1 => 1, 2 => 1, 3 => 1, 4 => 0, 5 => 1, 6 => 1, 7 => 1, 8 => 1, 9 => 1, 10 => 1,
			11 => 1, 12 => 0, 13 => 0, 14 => 0, 15 => 0, 16 => 0, 17 => 0, 18 => 0, 19 => 0, 20 => 0,
			21 => 0, 22 => 0, 23 => 0, 24 => 0, 25 => 0, 26 => 0, 27 => 0, 28 => 0, 29 => 0, 30 => 0,
			31 => 0, 32 => 0, 33 => 0, 34 => 0, 35 => 0, 36 => 0, 37 => 0, 38 => 0, 39 => 0, 40 => 0,
			41 => 0, 42 => 0, 43 => 0, 44 => 0, 45 => 0, 46 => 0, 47 => 0, 48 => 0, 49 => 0, 50 => 0,
			51 => 0, 52 => 0, 53 => 0, 54 => 0, 55 => 0, 56 => 0, 57 => 0, 58 => 0, 59 => 0, 60 => 0,
			61 => 0, 62 => 0, 63 => 0, 64 => 0, 65 => 0, 66 => 0, 67 => 0, 68 => 0, 69 => 0, 70 => 0,
			71 => 0, 72 => 0, 73 => 0, 74 => 0, 75 => 0, 76 => 0, 77 => 0, 78 => 0, 79 => 0, 80 => 0,
			81 => 1, 82 => 0, 83 => 0, 84 => 0, 85 => 0, 86 => 0, 87 => 0, 88 => 0
		);
	}

	/**
	 * get validation messages
	 *
	 * @return  array
	 */
	private function getInvalidRegistrationConfigMessages()
	{
		return array (
			0 => '', 1 => '', 2 => '', 3 => '', 4 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			5 => '', 6 => '', 7 => '', 8 => '', 9 => '', 10 => '', 11 => '',
			12 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			13 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 14 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			15 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 16 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			17 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 18 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			19 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 20 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			21 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 22 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			23 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 24 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			25 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 26 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			27 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 28 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			29 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 30 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			31 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 32 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			33 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 34 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			35 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 36 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			37 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 38 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			39 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 40 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			41 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 42 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			43 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 44 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			45 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 46 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			47 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 48 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			49 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 50 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			51 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 52 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			53 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 54 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			55 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 56 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			57 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 58 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			59 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 60 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			61 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 62 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			63 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 64 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			65 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 66 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			67 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 68 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			69 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 70 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			71 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 72 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			73 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 74 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			75 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 76 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			77 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 78 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			79 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 80 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			81 => '', 82 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),83 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			84 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 85 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			86 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'), 87 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR'),
			88 => Text::_('COM_TJLOGIN_DISPLAY_FIELD_ERROR')
		);
	}

	/**
	 * get server validation data
	 *
	 * @return  array
	 */
	public function getServerSideValidConfigs()
	{
		$params = ComponentHelper::getParams('com_tjlogin');

		$copyData = array (
			3 => array('email' => $params->get('dummy_email_pattern')),
			5 => array('email' => $params->get('dummy_email_pattern')),
			6 => array('password' => 'auto'),
			7 => array('password' => 'auto'),
			8 => array('password' => 'auto'),
			9 => array('email' => $params->get('dummy_email_pattern'), 'password' => 'auto'),
			10 => array('username' => 'email'),
			81 => array('email' => $params->get('dummy_email_pattern'), 'password' => 'auto')
		);

		$registrationFields = array('username' => $params->get('register_show_username'),
			'phonenumber' => $params->get('phonenumber_as_username'),
			'email' => $params->get('register_show_email'),
			'password' => $params->get('login_using_password'),
			'sendOtp' => $params->get('otp_verification'),
			'sendEmail' => $params->get('email_verification')
		);

		$allCases = $this->getAllRegistrationConfigs();
		$arrayLimit = count($allCases);
		$copyFields = array();

		for ($index = 0; $index < $arrayLimit; $index++)
		{
			if ($allCases[$index] == $registrationFields)
			{
				$copyFields = isset($copyData[$index]) ? $copyData[$index] : null;
			}
		}

		return $copyFields;
	}

	/**
	 * show Registration form fields config
	 *
	 * @return  array
	 */
	public function getRegistrationFields()
	{
		$params = ComponentHelper::getParams('com_tjlogin');

		$registrationFields = array('username' => $params->get('register_show_username', '1'),
			'phonenumber' => $params->get('phonenumber_as_username', '0'),
			'email' => $params->get('register_show_email', '1'),
			'password' => $params->get('login_using_password', '1'),
			'sendOtp' => $params->get('otp_verification', '0'),
			'sendEmail' => $params->get('email_verification', '1')
		);

		$allCases = $this->getAllRegistrationConfigs();
		$checkValidConfig = $this->getValidRegistrationConfigs();
		$errorMessage = $this->getInvalidRegistrationConfigMessages();
		$arrayLimit = count($allCases);

		for ($index = 0; $index < $arrayLimit; $index++)
		{
			if ($allCases[$index] == $registrationFields)
			{
				if ($checkValidConfig[$index] === 0)
				{
					throw new Exception($errorMessage[$index], 403);
				}

				return $registrationFields;
			}
		}
	}

	/**
	 * get user activation success messages
	 *
	 * @return  string
	 */
	public function getActivationSuccessMsg()
	{
		$setActivationMsg = array (
			0 => Text::_('COM_TJLOGIN_SUCCESS_ACTIVATION_OTP_AND_PASSWORD_MSG'), 1 => Text::_('COM_TJLOGIN_SUCCESS_ACTIVATION_OTP_AND_PASSWORD_MSG'),
			2 => Text::_('COM_TJLOGIN_SUCCESS_ACTIVATION_OTP_AND_PASSWORD_MSG'), 3 => Text::_('COM_TJLOGIN_SUCCESS_ACTIVATION_OTP_AND_PASSWORD_MSG'),
			5 => Text::_('COM_TJLOGIN_SUCCESS_ACTIVATION_OTP_AND_PASSWORD_MSG'), 6 => Text::_('COM_TJLOGIN_SUCCESS_ACTIVATION_OTP_MSG'),
			7 => Text::_('COM_TJLOGIN_SUCCESS_ACTIVATION_OTP_MSG'), 8 => Text::_('COM_TJLOGIN_SUCCESS_ACTIVATION_OTP_MSG'),
			9 => Text::_('COM_TJLOGIN_SUCCESS_ACTIVATION_OTP_MSG'), 10 => Text::_('COM_TJLOGIN_REGISTRATION_ACTIVATE_SUCCESS'),
			11 => Text::_('COM_TJLOGIN_REGISTRATION_ACTIVATE_SUCCESS'), 81 => Text::_('COM_TJLOGIN_SUCCESS_ACTIVATION_OTP_MSG')
		);

		$params = ComponentHelper::getParams('com_tjlogin');

		$registrationFields = array('username' => $params->get('register_show_username'),
			'phonenumber' => $params->get('phonenumber_as_username'),
			'email' => $params->get('register_show_email'),
			'password' => $params->get('login_using_password'),
			'sendOtp' => $params->get('otp_verification'),
			'sendEmail' => $params->get('email_verification')
		);

		$allCases = $this->getAllRegistrationConfigs();
		$checkValidConfig = $this->getValidRegistrationConfigs();

		$totalCases = count($allCases);

		$returnActivationMsg = '';

		for ($index = 0; $index < $totalCases; $index++)
		{
			if ($allCases[$index] == $registrationFields)
			{
				if ($checkValidConfig[$index] !== 0)
				{
					$returnActivationMsg = isset($setActivationMsg[$index]) ? $setActivationMsg[$index] : null;
				}
			}
		}

		return $returnActivationMsg;
	}
}
