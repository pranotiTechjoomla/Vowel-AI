<?php
/**
 * @package     JTicketing
 * @subpackage  com_jticketing
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2024 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\CMS\Router\Route;
use Joomla\Registry\Registry;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Http\Http;
use Joomla\CMS\Http\Response;
use Joomla\CMS\Log\Log;
use Joomla\CMS\Log\LogEntry;
use Joomla\CMS\Log\Logger\FormattedtextLogger;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\CMS\Uri\Uri;
use Microsoft\Graph\Graph;
use Microsoft\Graph\Model;
use GuzzleHttp\Client;
use Joomla\CMS\Object\CMSObject;

require JPATH_PLUGINS . '/tjevents/microsoftteamscalendar/vendor/autoload.php';

/**
 * JTicketing event class for microsoftteams calendar meetings.
 *
 * @since  3.0.0
 */
class JTicketingEventMicrosoftteamsCalendar extends JTicketingEventJticketing implements JticketingEventOnline
{
	/**
	 * Tenant ID of the microsoftteams calendar user/app
	 *
	 * @var    Http
	 * @since  3.0.0
	 */
	private $tenantId;

	/**
	 * Client ID for microsoftteams calendar app
	 *
	 * @var    string
	 * @since  3.0.0
	 */
	private $clientId;

	/**
	 * Client secrete for microsoftteams calendar app
	 *
	 * @var    string
	 * @since  3.0.0
	 */
	private $clientSecret;

	/**
	 * User ID / Object ID of microsoftteams calendar user
	 *
	 * @var    string
	 * @since  3.0.0
	 */
	private $objectId;

	/**
	 * Access token for graph client
	 *
	 * @var    string
	 * @since  3.0.0
	 */
	private $accessToken;

	/**
	 * Plugin params for tjevents microsoftteams calendar
	 *
	 * @var    object
	 * @since  3.0.0
	 */
	public $params;

	/**
	 * Online meeting join URL
	 *
	 * @var    string
	 * @since  3.0.0
	 */
	private $joinUrl;

	/**
	 * Online meeting ID
	 *
	 * @var    string
	 * @since  3.0.0
	 */
	private $meetingId;

	/**
	 * The graph client instance to access microsoftteams calendar apis
	 *
	 * @var    Http
	 * @since  3.0.0
	 */
	private $graph = null;

	/**
	 * The guzzle client to make http requests
	 *
	 * @var    Http
	 * @since  3.0.0
	 */
	private $guzzle = null;

	/**
	 * Constructor activating the default information of the event
	 *
	 * @param   JTicketingEventJticketing  $event  The event object
	 * @param   JTicketingVenue            $venue  The venue object
	 *
	 * @since   3.0.0
	 */
	public function __construct(JTicketingEventJticketing $event, JTicketingVenue $venue = null) // 1
	{
		parent::__construct($event->id);

		// Initialise the graph client and guzzle client
		$this->graph  = new Graph();
		$this->guzzle = new \GuzzleHttp\Client;

		// Get the venue details
		$venueObj = JT::venue($event->venue);
		$venueObj = empty($venueObj->id) && !is_null($venue) ? $venue : $venueObj;

		// Get the venue params to get client credentials for MSTeams
		$params             = new Registry($venueObj->getParams());
		$this->tenantId     = $params->get('tenantId', '');
		$this->clientId     = $params->get('clientId', '');
		$this->clientSecret = $params->get('clientSecret', '');
		$this->objectId     = $params->get('objectId', '');

		// Fetch the access token
		if (empty($this->accessToken))
		{
			$this->setAccessToken();
		}

		$this->loadMeetingIdAndUrl($this->id);
	}

	/**
	 * Set access token
	 *
	 * @return  Boolean  True on success
	 *
	 * @since   3.0.0
	 */
	private function setAccessToken()
	{
		$requestBody = [
			'form_params' => [
				'client_id'     => $this->clientId,
				'client_secret' => $this->clientSecret,
				'scope'         => 'https://graph.microsoft.com/.default',
				'grant_type'    => 'client_credentials',
			],
		];
		$url = Uri::getInstance('https://login.microsoftonline.com/' . $this->tenantId . '/oauth2/v2.0/token');
		$log = $this->getLogResponseObject('POST', $url->toString());

		try
		{
			$response          = $this->guzzle->post($url->toString(), $requestBody);
			$responseBody      = json_decode($response->getBody()->getContents());
			$this->accessToken = $responseBody->access_token;

			$this->graph->setAccessToken($this->accessToken);

			$log->body = $responseBody;
			$log->code = $response->getStatusCode();

			// $this->logResponse($log);

			return true;
		}
		catch (Exception $e)
		{
			$log->message = $e->getMessage();
			$log->code    = $e->getCode();

			$this->logResponse($log, true);

			return false;
		}
	}

	/**
	 * Create a graph client request for specified object
	 *
	 * @param   string  $endpoint   Endpoint url
	 * @param   string  $type  Type of request GET/POST/PUT/PATCH/DELETE
	 * @param   array   $body  Request body
	 * @param   object   $returnType  Fully qualified name of a class
	 *
	 * @return  array  Returns an array with sucess, message and result keys
	 *
	 * @since   3.0.0
	 */
	private function createGraphRequest($endpoint, $type, $body, $returnType, $headers= [])
	{
		$url = Uri::getInstance($endpoint)->toString();
		$log = $this->getLogResponseObject($type, $url);

		try
		{
			$request = $this->graph
					->createRequest($type, $url)
					->setReturnType($returnType);

			if (!empty($headers)) {
				$request->addHeaders($headers);
			}

			if (in_array($type, ['POST', 'PUT', 'PATCH']))
			{
				$request->attachBody($body);
			}

			$result = $request->execute();

			$log->body = $result;

			$this->logResponse($log);

			return ['success' => true, 'message' => null, 'result' => $result];
		}
		catch (Exception $e)
		{
			$log->message = $e->getMessage();
			$log->code    = $e->getCode();

			$this->logResponse($log, true);

			return ['success' => false, 'message' => $e->getMessage(), 'result' => null];
		}
	}

	/**
	 * Create a graph client request for specified collection
	 *
	 * @param   string  $endpoint    Endpoint url
	 * @param   object  $returnType  Fully qualified name of a class
	 * @param   int     $pageSize    Page size default is 999 (Max Value by Graph client)
	 *
	 * @return  array  Returns an array with sucess, message and result keys
	 *
	 * @since   3.0.0
	 */
	private function createGraphCollectionRequest($endpoint, $returnType, $pageSize = 999)
	{
		$url = Uri::getInstance($endpoint)->toString();
		$log = $this->getLogResponseObject('GET', $url);

		try
		{
			$result = $this->graph
				->createCollectionRequest("GET", $url)
				->setReturnType($returnType)
				->setPageSize($pageSize)
				->getPage();

			$log->body = $result;
			$this->logResponse($log);

			return ['success' => true, 'message' => null, 'result' => $result];
		}
		catch (Exception $e)
		{
			$log->message = $e->getMessage();
			$log->code    = $e->getCode();

			$this->logResponse($log, true);

			return ['success' => false, 'message' => $e->getMessage(), 'result' => null];
		}
	}

	/**
	 * Load the meeting related info from event params using event ID
	 *
	 * @param   string    $eventId   Event ID
	 *
	 * @return  void
	 *
	 * @since   3.0.0
	 */
	public function loadMeetingIdAndUrl($eventId)
	{
		$params                 = new Registry($this->params);
		$this->meetingId        = $params->get('microsoftteams.meeting_id', '');
		$this->joinUrl          = $params->get('microsoftteams.join_url', '');
	}

	/**
	 * Method to log the HTTP response
	 *
	 * @param   array    $data   Data array to log the response
	 * @param   boolean  $error  Flag to indicate that this is an error
	 *
	 * @return  boolean  True on success
	 *
	 * @since   3.0.0
	 */
	private function logResponse($data, $error = false)
	{
		static $logApiResponse = null;
		static $logBody        = '';

		if (is_null($logApiResponse))
		{
			$params         = $this->getPluginParams();
			$logApiResponse = $params->get('debug_integration', 1);
			$logBody        = $params->get('log_response', 0);
		}

		if (empty($logApiResponse))
		{
			return true;
		}

		$data->body = empty($logBody) ? '' : $data->body;
		$priority   = $error ? Log::ERROR : Log::INFO;
		$format     = '{DATETIME} | {PRIORITY} | {CLIENTIP} | {EVENTID} | {METHOD} | {URL} | {CODE} | {MESSAGE}';
		$message    = json_encode($data->body) . " | " . $data->eventId . " | " . $data->method . " | " . $data->url . " | " . $data->code . " | " . $data->message;
		$options    = array("text_file" => "microsoftteams_event_debug.log", "text_file_no_php" => true, 'text_entry_format' => $format);

		$formatLogger   = new FormattedtextLogger($options);
		$entry          = new LogEntry($message, $priority);

		$formatLogger->addEntry($entry);

		return true;
	}

	/**
	 * Get tjevents microsoftteams calendar plugin params
	 *
	 * @return  Object  Returns plugin params
	 *
	 * @since   3.0.0
	 */
	private function getPluginParams()
	{
		PluginHelper::importPlugin('tjevents', 'microsoftteamscalendar');
		$plugin = PluginHelper::getPlugin('tjevents', 'microsoftteamscalendar');
		$params = new Registry($plugin->params);

		return $params;
	}

	/**
	 * Get log response object
	 *
	 * @param   String  $method   HTTP method name of api
	 * @param   String  $url      URL of an api
	 * @param   String  $message  Error message
	 * @param   Number  $code     Error code or Response code received from api
	 * @param   String  $body     Response body received from api
	 *
	 * @return  Object  Eeturns object
	 *
	 * @since   3.0.0
	 */
	private function getLogResponseObject($method = '', $url = '', $code = 0, $message = '', $body = '')
	{
		$log = new stdClass;

		$log->method  = $method;
		$log->url     = $url;
		$log->message = $message;
		$log->code    = $code;
		$log->body    = $body;

		$log->eventId = $this->id;

		return $log;
	}

	/**
	 * Validate credentials by checking if the user exists with given ID
	 *
	 * @return  Boolean  True on success
	 *
	 * @since   3.0.0
	 */
	public function isValidCredentials()
	{
		$user = $this->createGraphRequest(
			'/users/' . $this->objectId,
			'GET',
			null,
			Model\User::class
		);

		return $user['success'];
	}

	/**
	 * Return the online meeting object
	 * https://docs.microsoft.com/en-us/graph/api/onlinemeeting-get?view=graph-rest-1.0&tabs=http
	 *
	 * @return  Object  Online meeting object
	 *
	 * @since   3.0.0
	 */
	private function getMeeting()
	{
		$meeting = $this->createGraphRequest(
			'/users/' . $this->objectId . '/events/' . $this->meetingId,
			'GET',
			null,
			Model\Event::class
		);

		return $meeting['result'];
	}

	/**
	 * Creates and returns the online meeting object
	 * https://docs.microsoft.com/en-us/graph/api/application-post-onlinemeetings?view=graph-rest-1.0&tabs=http
	 *
	 * @param   Object  $eventData   Event details
	 *
	 * @return  Object  Online meeting object
	 *
	 * @since   3.0.0
	 */
	private function createMeeting($eventData)
	{
		$params   = $this->getPluginParams();
		
		$timeZone = new DateTimeZone(JFactory::getApplication()->get('offset'));

		$body = array(
			"subject" => $eventData['title'],
			"body" => array(
				"contentType" => "HTML"
			),
			"start" => array(
				"dateTime" => (new DateTime($eventData['startdate']))->setTimeZone($timeZone)->format('Y-m-d\TH:i:s.u'),
				"timeZone" => $timeZone->getName()
			),
			"end" => array(
				"dateTime" => (new DateTime($eventData['enddate']))->setTimeZone($timeZone)->format('Y-m-d\TH:i:s.u'),
				"timeZone" => $timeZone->getName()
			),
			"allowNewTimeProposals" => true,
			"isOnlineMeeting" => true,
			"onlineMeetingProvider" => "teamsForBusiness"
		);

		$meeting = $this->createGraphRequest(
			'/users/' . $this->objectId . '/events/',
			'POST',
			$body,
			Model\Event::class,
			['Prefer' => 'include-unknown-enum-members']
		);

		// $emailSubject = Text::_('New MSTeams Event Created - ') . $eventData['title'];
		// $emailBody = "Hi, <br><br> New MSTeams meeting is created with title <b>" . $eventData['title'] ."</b>. <br><br>Below is the link of meeting <br>". Uri::getInstance($meeting['result']->getOnlineMeetingUrl2())->toString();

		// $mailer = JFactory::getMailer();
		// $mailer->setSubject($emailSubject);
		// $mailer->setBody($emailBody);
		// // $mailer->addRecipient(array('lms@ategroup.com', 'rahul.sakpal@ategroup.com'));
		// $mailer->isHtml(true);

		// $mailResult = $mailer->Send();
		
		return $meeting['result'];
	}

	/**
	 * Updates and returns the online meeting object
	 * https://docs.microsoft.com/en-us/graph/api/onlinemeeting-update?view=graph-rest-1.0&tabs=http
	 *
	 * @param   Object  $eventData   Event details
	 *
	 * @return  Object  Online meeting object
	 *
	 * @since   3.0.0
	 */
	private function updateMeeting($eventData)
	{
		$params = $this->getPluginParams();
		$timeZone = new DateTimeZone(JFactory::getApplication()->get('offset'));

		$body = array(
			"subject" => $eventData['title'],
			"body" => array(
				"contentType" => "HTML"
			),
			"start" => array(
				"dateTime" => (new DateTime($eventData['startdate']))->setTimeZone($timeZone)->format('Y-m-d\TH:i:s.u'),
				"timeZone" => $timeZone->getName()
			),
			"end" => array(
				"dateTime" => (new DateTime($eventData['enddate']))->setTimeZone($timeZone)->format('Y-m-d\TH:i:s.u'),
				"timeZone" => $timeZone->getName()
			),
			"allowNewTimeProposals" => true,
			"isOnlineMeeting" => true,
			"onlineMeetingProvider" => "teamsForBusiness"
		);

		$meeting = $this->createGraphRequest(
			'/users/' . $this->objectId . '/events/' . $this->meetingId,
			'PATCH',
			$body,
			Model\Event::class
		);

		return $meeting['result'];
	}

	/**
	 * Updates and returns the online meeting object
	 *
	 * @param   Object  $eventData   Event details
	 *
	 * @return  Object  Online meeting object
	 *
	 * @since   3.0.0
	 */
	public function addAttendeesToMeeting($eventData)
	{
		$params = json_decode($this->params);
		$globalConfig = JFactory::getConfig();
		$timeZone = $globalConfig->get('offset');

		// Convert start time from UTC to local timezone
		$startDateTime = new DateTime($params->microsoftteams->start_time);
		$startDateTime->setTimezone(new DateTimeZone($timeZone));
		$startDateTimeFormatted = $startDateTime->format('Y-m-d\TH:i:s');

		// Convert end time from UTC to local timezone
		$endDateTime = new DateTime($params->microsoftteams->end_time);
		$endDateTime->setTimezone(new DateTimeZone($timeZone));
		$endDateTimeFormatted = $endDateTime->format('Y-m-d\TH:i:s');

		// Extract existing attendees
		$existingAttendees = $this->getMeeting()->getAttendees(); // Assuming getAttendees() fetches the attendees array
		if (!is_array($existingAttendees)) {
			$existingAttendees = [];
		}

		// Add the new attendee if not already present
		$newAttendeeEmail = $eventData;
		$newAttendeeExists = false;

		foreach ($existingAttendees as $attendee) {
			if ($attendee['emailAddress']['address'] === $newAttendeeEmail) {
				$newAttendeeExists = true;
				break;
			}
		}

		if (!$newAttendeeExists) {
			$existingAttendees[] = array(
				"emailAddress" => array(
					"address" => $newAttendeeEmail,
					"name" => ""
				),
				"type" => "required",
				"status" => array( // Default status for new attendees
					"response" => "none",
					"time" => "0001-01-01T00:00:00Z"
				)
			);
		}
		
		// Build the request body
		$body = array(
			"attendees" => $existingAttendees,
		);

		// Update the meeting
		$meeting = $this->createGraphRequest(
			'/users/' . $this->objectId . '/events/' . $this->meetingId,
			'PATCH',
			$body,
			Model\Event::class
		);
	}

	/**
	 * Method to save the Event object to the database
	 *
	 * @param   array  $data  The event data to be bind with the object
	 *
	 * @return  boolean  True on success
	 *
	 * @since   3.0.0
	 */
	public function save($data)
	{
		//$meeting = $data['venuechoice'] === 'existing' ? $this->updateMeeting($data) : $this->createMeeting($data);

		if($data['venuechoice'] === 'existing')
		{
			$meeting = $this->updateMeeting($data);
			$this->updateParams($meeting, $data, 'update');
		}
		else
		{
			$meeting = $this->createMeeting($data);
			$this->updateParams($meeting, $data, 'new');
		}

		return true;
	}

	/**
	 * This method prepare the params data to be stored against the event
	 *
	 * @param   object  $meeting        Online meeting object
	 * @param   array   $eventData      Event Data
	 *
	 * @return  boolean  True on success
	 *
	 * @since   3.0.0
	 */
	private function updateParams($meeting, $eventData, $mode)
	{
		if($mode == 'new')
		{
			$oldParams = isset($eventData['params']) ? $eventData['params'] : array();
		
			$newParams = array(
				'meeting_id' => $meeting->getId(),
				'host_id'    => $this->objectId,
				'start_time' => $eventData['startdate'],
                'end_time' => $eventData['enddate'],
				'join_url'   => Uri::getInstance($meeting->getOnlineMeetingUrl2())->toString()
			);

			if (is_string($oldParams))
			{
				if (json_decode($oldParams))
				{
					$oldParams = json_decode($oldParams);
				}
			}

			if (is_array($oldParams))
			{
				$oldParams['microsoftteams'] = $newParams;
			}

			if (is_object($oldParams))
			{
				$oldParams->microsoftteams = $newParams;
			}

			$this->params = json_encode($oldParams);

			return true;
		}
		else
		{
			$params = json_decode($this->params);

			if (isset($params->microsoftteams) && isset($params->microsoftteams->start_time)) {
				$params->microsoftteams->start_time = $eventData['startdate'];
				$params->microsoftteams->end_time = $eventData['enddate'];
			}

			$this->params = json_encode($params);
			
			return true;
		}
	}

	/**
	 * Method to get Meeting attendance
	 * https://docs.microsoft.com/en-us/graph/api/resources/meetingattendancereport?view=graph-rest-1.0
	 *
	 * @return  boolean|array  False on failure and return attendee array on success
	 *
	 * @since   3.0.0
	 */
	public function getAttendance()
	{
		$this->setAccessToken();

		$filterUrl = urlencode($this->joinUrl);

		$joinUrlMeeting = $this->createGraphRequest(
			"/users/{$this->objectId}/onlineMeetings?\$filter=JoinWebUrl eq '{$filterUrl}'",
			'GET',
			null,
			Model\OnlineMeeting::class
		);


		$meetings = $this->createGraphCollectionRequest(
			'/users/' . $this->objectId . '/onlineMeetings/' . $joinUrlMeeting['result'][0]->getId() . '/attendanceReports',
			Model\MeetingAttendanceReport::class
		);		
		
		if (!$meetings['success']) {
			return false;
		}

		// echo "<pre>";
		// print_r($this->accessToken);
		// echo "\n";
		// print_r($this->objectId);
		// echo "\n";
		// print_r($joinUrlMeeting['result'][0]->getId());
		// echo "\n";
		// print_r($meetings);
		// die("hellos");

		//echo "<pre>";print_r($joinUrlMeeting['result']);die("test");

		//$meeting = $meetings['result'][0];

		// foreach ($meetings as $meeting)
		// {
		// 	$participants = $this->createGraphCollectionRequest(
		// 		'/users/' . $this->objectId . '/onlineMeetings/' . $joinUrlMeeting['result'][0]->getId() . '/attendanceReports/' . $meeting->getId() . '/attendanceRecords',
		// 		Model\AttendanceRecord::class,
		// 		$meeting->getTotalParticipantCount()
		// 	);

		// 	if (!$participants['success']) {
		// 		return false;
		// 	}

		// 	$participants = json_decode(json_encode($participants['result']), true);

		// }


		$combinedParticipantes = [];
		$uniqueParticipants = [];

		$basePath = '/users/' . $this->objectId . '/onlineMeetings/' . $joinUrlMeeting['result'][0]->getId() . '/attendanceReports/';

		foreach ($meetings['result'] as $meeting)
		{
			$attendancePath = $basePath . $meeting->getId() . '/attendanceRecords';
			$participantsResponse = $this->createGraphCollectionRequest(
				$attendancePath,
				Model\AttendanceRecord::class,
				$meeting->getTotalParticipantCount()
			);

			if (!$participantsResponse['success']) {
				return false;
			}

			$participants = $participantsResponse['result'];

			foreach ($participants as $participant) {
				if (method_exists($participant, 'getEmailAddress')) {
					$emailAddress = $participant->getEmailAddress();

					if ($emailAddress && !isset($uniqueParticipants[$emailAddress])) {
						$uniqueParticipants[$emailAddress] = true;
						$combinedParticipantes[] = json_decode(json_encode($participant), true);
					}
				}
			}
		}

		$attendees = array();

		foreach ($combinedParticipantes as $participant)
		{
			// Exclude the organiser
			if ($participant['role'] === 'Organizer') {
				continue;
			}

			$attendee = JT::table('attendees');
			$attendee->load(array('owner_email' => $participant['emailAddress'], 'event_id' => $this->integrationId));
			$attendeeId = $attendee->id;

			// If attendee is not present
			if (!$attendeeId)
			{
				continue;
			}

			$firstConnect = $participant['attendanceIntervals'][0];
			$startDate    = Factory::getDate($firstConnect['joinDateTime'])->toSql();
			$endDate      = Factory::getDate($firstConnect['leaveDateTime'])->toSql();

			$attendees[$attendeeId]['email']        = $participant['emailAddress'];
			$attendees[$attendeeId]['checkin']      = $startDate;
			$attendees[$attendeeId]['checkout']     = $endDate;
			$attendees[$attendeeId]['registrantId'] = $participant['id'];
			$attendees[$attendeeId]['spentTime']    = $firstConnect['durationInSeconds'];
		}

		return $attendees;
	}

	/**
	 * Return the event join url for participant
	 *
	 * @param   JTicketingAttendee  $attendee  Attendee Object
	 *
	 * @return  string  The join URL required to attend event
	 *
	 * @since   3.0.0
	 */
	public function getJoinUrl(JTicketingAttendee $attendee)
	{
		return $this->joinUrl;
	}

	/**
	 * Method to get the list of all the event
	 *
	 * @param   array  $query  filters used to retrieve meetings
	 *
	 * @return  array  List of events
	 *
	 * @since   3.0.0
	 */
	public function list(array $query = [])
	{
		return array();
	}

	/**
	 * Method to add registrant against event
	 *
	 * @param   JTicketingAttendee  $attendee  Attendee Object
	 * @param   array               $data      Registrant data
	 *
	 * @return  boolean  True on success
	 *
	 * @since   3.0.0
	 */
	public function addAttendee(JTicketingAttendee $attendee, $data = [])
	{
		return true;
	}

	/**
	 * Method to remove the meeting details
	 *
	 * @return  boolean True on success
	 *
	 * @since   3.0.0
	 */
	public function delete()
	{
		$body = array(
			'subject'       => $eventData['title'],
			'startDateTime' => Factory::getDate($eventData['startdate'], 'UTC')->format('Y-m-d\TH:i:s.u+05:30'),
			'endDateTime'   => Factory::getDate($eventData['enddate'], 'UTC')->format('Y-m-d\TH:i:s.u+05:30'),
		);

		$meeting = $this->createGraphRequest(
			'/users/' . $this->objectId . '/events/' . $this->meetingId,
			'DELETE',
			null,
			Model\Event::class
		);

		return $meeting['success'];
	}

	/**
	 * Method to delete registrant against event
	 *
	 * @param   JTicketingAttendee  $attendee  Attendee Object
	 *
	 * @return  boolean  True on success
	 *
	 * @since   3.0.0
	 */
	public function deleteAttendee(JTicketingAttendee $attendee)
	{
		return true;
	}

	/**
	 * Method to get Meeting Recording Url
	 *
	 * @return  boolean|String  False on failure and return recording Url
	 *
	 * @since   3.0.0
	 */
	public function getRecording()
	{
		$this->setAccessToken();

		$filterUrl = urlencode($this->joinUrl);

		$joinUrlMeeting = $this->createGraphRequest(
			"/users/{$this->objectId}/onlineMeetings?\$filter=JoinWebUrl eq '{$filterUrl}'",
			'GET',
			null,
			Model\OnlineMeeting::class
		);

		$recording = $this->createGraphRequest(
			'/users/' . $this->objectId . '/onlineMeetings/' . $joinUrlMeeting['result'][0]->getId() . '/recordings',
			'GET',
			null,
			Model\OnlineMeeting::class
		);
		
		if (!$recording['success']) {
			return false;
		}
		
		$recording = $recording['result'][0];
		
		$recordings = $this->createGraphRequest(
			'/users/' . $this->objectId . '/onlineMeetings/' . $joinUrlMeeting['result'][0]->getId() . '/recordings/' . $recording->getId(),
			'GET',
			null,
			Model\CallRecordingEventMessageDetail::class
		);

		$recordingContentUrl = $recordings['result']->getRecordingContentUrl();

		$recordingData = new stdClass;
		$recordingData->recordingContentUrl = $recordingContentUrl;
		$recordingData->accessToken = $this->accessToken;
		
		return $recordingData;
	}

	public function getMailReplacementTags(JTicketingAttendee $attendee)
	{
		return '';
	}

	/**
	 * Update Event params after saving the event.
	 *
	 * @param   int  $id  Event id
	 *
	 * @return  boolean
	 *
	 * @since   3.3.1
	 */
	public function updateParamsAfterEventSave()
	{
		$params = json_decode($this->params);

		if (empty($params->microsoftteams->meeting_id))
		{
			$params->microsoftteams->meeting_id = $this->meetingId;
			$params->microsoftteams->join_url   = $this->joinUrl;

			$event         = new JTicketingEventJticketing($this->id);
			$event->params = json_encode($params);
			$event->save($data);
		}

		return true;
	}
}
