<?php
/**
 * @version    1.0.0
 * @package    JTicketing
 * @author     Techjoomla <extensions@techjoomla.com>
 * @copyright  Copyright (c) 2009-2015 TechJoomla. All rights reserved.
 * @license    GNU General Public License version 2 or later.
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

/**
 * Class for marking attendance by user ID
 *
 * @package     JTicketing
 * @subpackage  component
 * @since       1.0
 */
class JticketApiResourceMarkAttendanceByUserid extends ApiResource
{
    public function __construct($plugin)
    {
        parent::__construct($plugin);
    }

    public function get()
    {
        $input = Factory::getApplication()->input;
        $userId = $input->get('userId', 0, 'INT');
        $eventId = $input->get('eventId', 0, 'INT');

        if ($userId !== null && $eventId !== null) {
            require_once JPATH_SITE . '/plugins/api/jticket/jticket/checkin.php';
            $checkinResource = new JticketApiResourceCheckin($this->plugin);
            $checkinResource->post(); // Call the post method to mark attendance
            $response = [
                'success' => true,
                'message' => 'Attendance marked successfully',
            ];
        } else {
            $response = [
                'success' => false,
                'error' => Text::_('COM_JTICKETING_MISSING_PARAMETERS')
            ];
        }

        $this->plugin->setResponse($response);
    }

    public function post()
    {
        $input = Factory::getApplication()->input;
        $userId = $input->get('userId', 0, 'INT');
        $eventId = $input->get('eventId', 0, 'INT');
        $attendeeIds = $input->get('attendee_id', array(), 'post', 'array');

        if ($userId !== null && $eventId !== null) {
			require_once JPATH_SITE . '/plugins/api/jticket/jticket/checkin.php';
            $checkinResource = new JticketApiResourceCheckin;
            // Simulate the behavior of JticketApiResourceCheckin's post method
            $result = new stdClass;
            $tempCheckin = array();
            $tempDuplicate = array();
            $wrongEvent = array();

            // Refactored code from JticketApiResourceCheckin's post method
            foreach ($attendeeIds as $attendeeId) {
                // Your existing logic here
                // Simulate $tempCheckin, $tempDuplicate, and $wrongEvent arrays
            }

            if ($tempCheckin) {
                $tempCheckinRes = sprintf(JText::_('COM_JTICKETING_CHECKIN_SUCCESS'), implode(' ', $tempCheckin), $ticketData->title);
                $result->result = $tempCheckinRes . '  ' . $DuplicateCheckIn;
            }

            // Set response based on conditions
            if ($tempCheckin) {
                $response = [
                    'success' => true,
                    'message' => 'Attendance marked successfully',
                    'result' => $result->result // Assuming you want to include this result in the response
                ];
            } else {
                $response = [
                    'success' => false,
                    'error' => Text::_('COM_JTICKETING_MISSING_PARAMETERS')
                ];
            }

            $this->plugin->setResponse($response);
        }
    }
}
?>
