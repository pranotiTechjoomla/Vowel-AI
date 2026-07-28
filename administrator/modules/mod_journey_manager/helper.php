<?php
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Response\JsonResponse;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

class ModJourneyManagerHelper
{
    /**
     * Cache the presence of journey_groups column.
     *
     * @var bool|null
     */
    protected static $hasJourneyGroupsColumn = null;

    protected static function canManageJourneys()
    {
        return Factory::getUser()->authorise('core.manage', 'com_modules');
    }

    protected static function checkRequestToken()
    {
        if (class_exists(Session::class))
        {
            return Session::checkToken('request');
        }

        if (class_exists('JSession'))
        {
            return \JSession::checkToken('request');
        }

        return false;
    }

    protected static function validateWriteRequest()
    {
        if (!self::checkRequestToken())
        {
            throw new \RuntimeException('Invalid token. Please refresh the page and try again.');
        }

        if (!self::canManageJourneys())
        {
            throw new \RuntimeException('You are not allowed to manage journeys.');
        }
    }

    protected static function getJsonInputArray()
    {
        $json = file_get_contents('php://input');

        if ($json === false || trim($json) === '')
        {
            return array();
        }

        $decoded = json_decode($json, true);

        return is_array($decoded) ? $decoded : array();
    }

    public static function hasJourneyGroupsColumn()
    {
        if (self::$hasJourneyGroupsColumn !== null)
        {
            return self::$hasJourneyGroupsColumn;
        }

        $db = Factory::getDbo();
        $table = $db->replacePrefix('#__tjlms_journey');
        $query = $db->getQuery(true)
            ->select('COUNT(*)')
            ->from('INFORMATION_SCHEMA.COLUMNS')
            ->where('TABLE_SCHEMA = DATABASE()')
            ->where('TABLE_NAME = ' . $db->quote($table))
            ->where('COLUMN_NAME = ' . $db->quote('journey_groups'));
        $db->setQuery($query);

        self::$hasJourneyGroupsColumn = ((int) $db->loadResult() > 0);

        return self::$hasJourneyGroupsColumn;
    }

    public function getAvailableCourses()
    {
        $db = Factory::getDbo();
        $query = $db->getQuery(true)
            ->select(['id', 'title'])
            ->from('#__tjlms_courses')
            ->where($db->quoteName('state') . ' = 1');
        $db->setQuery($query);

        return $db->loadAssocList();
    }

    public static function getAjax()
    {
        try {
            self::validateWriteRequest();

            if (!self::hasJourneyGroupsColumn())
            {
                return new JsonResponse(array('success' => false, 'message' => 'Journey groups column is missing. Please run the approved migration before saving group assignments.'));
            }

            $app = Factory::getApplication();
            $payload = self::getJsonInputArray();
            $input = $app->input;

            $title = isset($payload['title']) ? trim((string) $payload['title']) : $input->getString('title', '');
            $description = isset($payload['description']) ? trim((string) $payload['description']) : $input->getString('description', '');
            $id = isset($payload['journey_id']) ? (int) $payload['journey_id'] : $input->getInt('journey_id', 0);

            $coursesRaw = isset($payload['courses']) ? $payload['courses'] : $input->get('courses', '[]', 'raw');
            $courses = is_array($coursesRaw) ? $coursesRaw : json_decode((string) $coursesRaw, true);
            if (!is_array($courses))
            {
                $courses = array();
            }

            $journeyGroupsRaw = isset($payload['journey_groups']) ? $payload['journey_groups'] : $input->get('journey_groups', '[]', 'raw');
            $journeyGroups = is_array($journeyGroupsRaw) ? $journeyGroupsRaw : json_decode((string) $journeyGroupsRaw, true);
            if (!is_array($journeyGroups))
            {
                $journeyGroups = array();
            }
            $journeyGroups = array_values(array_unique(array_filter(array_map('intval', $journeyGroups))));

            if (empty($title) || empty($description)) {
                throw new \InvalidArgumentException('Title and description are required.');
            }

            $db = Factory::getDbo();
            $query = $db->getQuery(true);
            $coursesJson = json_encode($courses);
            $journeyGroupsJson = json_encode($journeyGroups);

            if (!empty($id)) {
                $fields = [
                    $db->quoteName('title') . ' = ' . $db->quote($title),
                    $db->quoteName('description') . ' = ' . $db->quote($description),
                    $db->quoteName('courses') . ' = ' . $db->quote($coursesJson),
                    $db->quoteName('journey_groups') . ' = ' . $db->quote($journeyGroupsJson),
                ];
                $query->update($db->quoteName('#__tjlms_journey'))
                    ->set($fields)
                    ->where($db->quoteName('id') . ' = ' . $db->quote($id));
            } else {
                $columns = ['title', 'description', 'courses', 'journey_groups'];
                $values = [
                    $db->quote($title),
                    $db->quote($description),
                    $db->quote($coursesJson),
                    $db->quote($journeyGroupsJson),
                ];
                $query->insert($db->quoteName('#__tjlms_journey'))
                    ->columns($db->quoteName($columns))
                    ->values(implode(', ', $values));
            }

            $db->setQuery($query);
            $db->execute();

            $journeyId = !empty($id) ? (int) $id : (int) $db->insertid();

            $groupTitles = self::getGroupTitlesByIds($journeyGroups);

            return new JsonResponse(array(
                'success' => true,
                'message' => 'Journey saved successfully.',
                'journey' => array(
                    'id'               => $journeyId,
                    'title'            => $title,
                    'description'      => $description,
                    'courses'          => $courses,
                    'journey_groups'   => $groupTitles,
                    'journey_group_ids' => $journeyGroups,
                ),
            ));
        } catch (\Exception $e) {
            return new JsonResponse(array('success' => false, 'message' => $e->getMessage()));
        }
    }

    public function getExistingJourneys()
    {
        $db     = Factory::getDbo();
        $select = array('id', 'title', 'description', 'courses');

        if (self::hasJourneyGroupsColumn())
        {
            $select[] = 'journey_groups';
        }

        $query = $db->getQuery(true)
            ->select($select)
            ->from('#__tjlms_journey');
        $db->setQuery($query);

        $rows = $db->loadAssocList();

        foreach ($rows as &$row)
        {
            if (!isset($row['journey_groups']))
            {
                $row['journey_groups'] = '[]';
            }
        }
        unset($row);

        return $rows;
    }

    public static function getUserGroupsList()
    {
        $db = Factory::getDbo();
        $query = $db->getQuery(true)
            ->select(array($db->quoteName('id'), $db->quoteName('title'), $db->quoteName('parent_id')))
            ->from($db->quoteName('#__usergroups'))
            ->order($db->quoteName('title') . ' ASC');
        $db->setQuery($query);

        return $db->loadAssocList();
    }

    protected static function getGroupTitlesByIds(array $groupIds)
    {
        if (empty($groupIds))
        {
            return array();
        }

        $db = Factory::getDbo();
        $groupIds = array_values(array_unique(array_map('intval', $groupIds)));
        $query = $db->getQuery(true)
            ->select(array($db->quoteName('id'), $db->quoteName('title')))
            ->from($db->quoteName('#__usergroups'))
            ->where($db->quoteName('id') . ' IN (' . implode(',', $groupIds) . ')');
        $db->setQuery($query);
        $rows = (array) $db->loadAssocList();
        $byId = array();

        foreach ($rows as $row)
        {
            $byId[(int) $row['id']] = $row['title'];
        }

        $titles = array();

        foreach ($groupIds as $gid)
        {
            if (isset($byId[$gid]))
            {
                $titles[] = $byId[$gid];
            }
        }

        return $titles;
    }

    public function getJourneys()
    {
        $db = Factory::getDbo();
        $query = $db->getQuery(true);

        $query->select($db->quoteName(['id', 'title']))
            ->from($db->quoteName('#__tjlms_journey'))
            ->order('title ASC');

        $db->setQuery($query);
        return $db->loadObjectList();
    }

    public function getUsers()
    {
        $db = Factory::getDbo();

        $query = $db->getQuery(true)
            ->select($db->quoteName(['id', 'name']))
            ->from($db->quoteName('#__users'))
            ->where($db->quoteName('block') . ' = 0')
            ->order('name ASC');
        $db->setQuery($query);
        $users = $db->loadObjectList();

        // Fetch user-group memberships so the front-end can filter by group.
        $mapQuery = $db->getQuery(true)
            ->select([$db->quoteName('user_id'), $db->quoteName('group_id')])
            ->from($db->quoteName('#__user_usergroup_map'));
        $db->setQuery($mapQuery);
        $memberships = $db->loadAssocList();

        $userGroupMap = array();
        foreach ($memberships as $m)
        {
            $uid = (int) $m['user_id'];
            $gid = (int) $m['group_id'];
            if (!isset($userGroupMap[$uid]))
            {
                $userGroupMap[$uid] = array();
            }
            $userGroupMap[$uid][] = $gid;
        }

        foreach ($users as $user)
        {
            $user->groups = isset($userGroupMap[(int) $user->id]) ? $userGroupMap[(int) $user->id] : array();
        }

        return $users;
    }

    public static function assignJourneyAjax()
    {
        try {
            self::validateWriteRequest();

            $app = Factory::getApplication();
            $input = $app->input;

            $contentType = isset($_SERVER['CONTENT_TYPE']) ? $_SERVER['CONTENT_TYPE'] : '';
            if (strpos($contentType, 'application/json') !== false) {
                $json = json_decode(file_get_contents('php://input'), true);
                $journeyId = isset($json['journey_id']) ? (int) $json['journey_id'] : 0;
                $userIds = isset($json['user_ids']) ? $json['user_ids'] : [];
            } else {
                $journeyId = $input->getInt('journey_id');
                $userIds = $input->get('user_ids', [], 'array');
            }

            if (!empty($userIds) && is_array($userIds) && is_string($userIds[0])) {
                $userIds = explode(',', $userIds[0]);
            } elseif (!empty($userIds) && is_string($userIds)) {
                $userIds = explode(',', $userIds);
            }

            if ($journeyId && !empty($userIds)) {
                $db             = Factory::getDbo();
                $newlyAssigned  = [];

                foreach ($userIds as $userId) {
                    $userId = (int) trim($userId);
                    if (!$userId) {
                        continue;
                    }

                    $query = $db->getQuery(true)
                                ->select('COUNT(*)')
                                ->from($db->quoteName('#__tjlms_user_journey'))
                                ->where($db->quoteName('userid')    . ' = ' . $userId)
                                ->where($db->quoteName('journeyid') . ' = ' . (int) $journeyId);
                    $db->setQuery($query);
                    $exists = (int) $db->loadResult();

                    if (!$exists) {
                        $query = $db->getQuery(true)
                                    ->insert($db->quoteName('#__tjlms_user_journey'))
                                    ->columns($db->quoteName(['userid', 'journeyid']))
                                    ->values($userId . ', ' . (int) $journeyId);
                        $db->setQuery($query);
                        $db->execute();

                        $newlyAssigned[] = $userId;
                    }
                }

                // Send notification to each newly assigned user
                foreach ($newlyAssigned as $notifyUserId) {
                    self::sendJourneyAssignedNotification((int) $journeyId, $notifyUserId);
                }

                $notified = count($newlyAssigned);
                $message  = $notified > 0
                    ? 'Journey assigned successfully! Notification sent to ' . $notified . ' user(s).'
                    : 'All selected users were already assigned to this journey.';

                return new JsonResponse(['success' => true, 'message' => $message]);
            } else {
                return new JsonResponse(['success' => false, 'message' => 'Please select a journey and at least one user.']);
            }
        } catch (\Exception $e) {
                return new JsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
        }
    }

    /**
     * Get users assigned to a journey (for AJAX).
     *
     * @return \Joomla\CMS\Response\JsonResponse
     */
    public static function getAssignedUsersAjax()
    {
        try {
            $app = Factory::getApplication();
            $journeyId = $app->input->getInt('journey_id', 0);

            if (!$journeyId) {
                return new JsonResponse(['success' => false, 'message' => 'Invalid journey.']);
            }

            $db = Factory::getDbo();
            $query = $db->getQuery(true)
                ->select([$db->quoteName('u.id'), $db->quoteName('u.name')])
                ->from($db->quoteName('#__tjlms_user_journey', 'uj'))
                ->join('INNER', $db->quoteName('#__users', 'u') . ' ON u.id = uj.userid')
                ->where($db->quoteName('uj.journeyid') . ' = ' . (int) $journeyId)
                ->order($db->quoteName('u.name') . ' ASC');
            $db->setQuery($query);
            $users = $db->loadAssocList();

            return new JsonResponse(['success' => true, 'users' => $users]);
        } catch (\Exception $e) {
            return new JsonResponse(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    /**
     * Delete a journey and all its user assignments (for AJAX).
     *
     * @return \Joomla\CMS\Response\JsonResponse
     */
    public static function deleteJourneyAjax()
    {
        try {
            self::validateWriteRequest();

            $contentType = isset($_SERVER['CONTENT_TYPE']) ? $_SERVER['CONTENT_TYPE'] : '';
            if (strpos($contentType, 'application/json') !== false) {
                $json      = json_decode(file_get_contents('php://input'), true);
                $journeyId = isset($json['journey_id']) ? (int) $json['journey_id'] : 0;
            } else {
                $journeyId = Factory::getApplication()->input->getInt('journey_id');
            }

            if (!$journeyId) {
                return new JsonResponse(['success' => false, 'message' => 'Invalid journey ID.']);
            }

            $db = Factory::getDbo();

            // Remove all user assignments first
            $q = $db->getQuery(true)
                ->delete($db->quoteName('#__tjlms_user_journey'))
                ->where($db->quoteName('journeyid') . ' = ' . $journeyId);
            $db->setQuery($q);
            $db->execute();

            // Delete the journey itself
            $q = $db->getQuery(true)
                ->delete($db->quoteName('#__tjlms_journey'))
                ->where($db->quoteName('id') . ' = ' . $journeyId);
            $db->setQuery($q);
            $db->execute();

            return new JsonResponse(['success' => true, 'message' => 'Journey deleted successfully.']);
        } catch (\Exception $e) {
            return new JsonResponse(['success' => false, 'message' => $e->getMessage()]);
        }
    }

    // ────────────────────────────────────────────────────────────────────
    // Notification helpers
    // ────────────────────────────────────────────────────────────────────

    /**
     * Ensure the journey_assigned notification template exists in the DB.
     * Inserts both the parent template row and the default email config
     * the first time it is called; subsequent calls are a cheap SELECT.
     *
     * @return int  Template ID, or 0 on failure.
     */
    /**
     * Return the canonical replacement-tags JSON in the format TJNotifications
     * admin expects: array of {tag, description} objects.
     */
    protected static function getNotificationTags()
    {
        return json_encode([
            ['name' => 'journey.title',       'description' => 'Title of the assigned journey'],
            ['name' => 'journey.description', 'description' => 'Description of the assigned journey'],
            ['name' => 'user.name',           'description' => 'Full name of the assigned user'],
            ['name' => 'user.email',          'description' => 'Email address of the assigned user'],
            ['name' => 'site.name',           'description' => 'Name of the website / platform'],
            ['name' => 'site.url',            'description' => 'Root URL of the website'],
        ]);
    }

    /**
     * Return the default professional HTML email body.
     * Used only when creating a brand-new config row — existing admin edits
     * are never overwritten.
     */
    protected static function getNotificationEmailBody()
    {
        return
            '<p style="margin:0 0 14px;font-size:15px;">Dear {{user.name}},</p>'

          . '<p style="margin:0 0 14px;font-size:14px;line-height:1.6;">'
          . 'We are pleased to inform you that a new learning journey has been assigned '
          . 'to you on <strong>{{site.name}}</strong>. Please find the details below.'
          . '</p>'

          . '<table cellpadding="0" cellspacing="0" border="0" '
          .        'style="width:100%;border-collapse:collapse;margin:20px 0;'
          .               'font-size:13px;border:1px solid #dde4ee;border-radius:8px;overflow:hidden;">'
          .   '<thead>'
          .     '<tr style="background:#0A2F7B;">'
          .       '<th style="padding:10px 16px;text-align:left;color:#fff;font-weight:600;width:160px;">Field</th>'
          .       '<th style="padding:10px 16px;text-align:left;color:#fff;font-weight:600;">Details</th>'
          .     '</tr>'
          .   '</thead>'
          .   '<tbody>'
          .     '<tr style="background:#f8fafc;">'
          .       '<td style="padding:10px 16px;font-weight:600;color:#334155;border-bottom:1px solid #e2e8f0;">Journey Title</td>'
          .       '<td style="padding:10px 16px;color:#0f172a;border-bottom:1px solid #e2e8f0;">{{journey.title}}</td>'
          .     '</tr>'
          .     '<tr>'
          .       '<td style="padding:10px 16px;font-weight:600;color:#334155;vertical-align:top;">Description</td>'
          .       '<td style="padding:10px 16px;color:#0f172a;">{{journey.description}}</td>'
          .     '</tr>'
          .   '</tbody>'
          . '</table>'

          . '<p style="margin:0 0 14px;font-size:14px;line-height:1.6;">'
          . 'To begin your learning journey, please log in to your account at '
          . '<a href="{{site.url}}" style="color:#0369c7;">{{site.url}}</a>.'
          . '</p>'

          . '<p style="margin:0 0 14px;font-size:14px;line-height:1.6;">'
          . 'Should you have any questions or require assistance, please do not hesitate '
          . 'to contact your administrator.'
          . '</p>'

          . '<p style="margin:24px 0 0;font-size:14px;line-height:1.6;">'
          . 'Kind regards,<br>'
          . '<strong>{{site.name}} Team</strong>'
          . '</p>';
    }

    protected static function ensureNotificationTemplate()
    {
        $db = Factory::getDbo();

        try {
            // ── Check whether parent template already exists ─────────────
            $query = $db->getQuery(true)
                ->select($db->quoteName('id'))
                ->from($db->quoteName('#__tj_notification_templates'))
                ->where($db->quoteName('client') . ' = ' . $db->quote('com_tjlms'))
                ->where($db->quoteName('key')    . ' = ' . $db->quote('journey_assigned'));
            $db->setQuery($query);
            $templateId = (int) $db->loadResult();

            $tags = self::getNotificationTags();

            if ($templateId) {
                // Always sync replacement_tags so admin display shows correct
                // tag names — this is pure metadata, never affects sending.
                $query = $db->getQuery(true)
                    ->update($db->quoteName('#__tj_notification_templates'))
                    ->set($db->quoteName('replacement_tags') . ' = ' . $db->quote($tags))
                    ->where($db->quoteName('id') . ' = ' . $templateId);
                $db->setQuery($query);
                $db->execute();

                return $templateId;
            }

            // ── Insert parent template row ───────────────────────────────
            $query = $db->getQuery(true)
                ->insert($db->quoteName('#__tj_notification_templates'))
                ->columns($db->quoteName(['client', 'key', 'title', 'replacement_tags', 'user_control', 'core', 'state']))
                ->values(implode(', ', [
                    $db->quote('com_tjlms'),
                    $db->quote('journey_assigned'),
                    $db->quote('Journey Assigned to User'),
                    $db->quote($tags),
                    0, 1, 1,
                ]));
            $db->setQuery($query);
            $db->execute();
            $templateId = (int) $db->insertid();

            if (!$templateId) {
                return 0;
            }

            // ── Insert default email config (language wildcard) ──────────
            // Body is set only once here — admin edits are preserved thereafter.
            $query = $db->getQuery(true)
                ->insert($db->quoteName('#__tj_notification_template_configs'))
                ->columns($db->quoteName(['template_id', 'backend', 'language', 'subject', 'body', 'params', 'state']))
                ->values(implode(', ', [
                    (int) $templateId,
                    $db->quote('email'),
                    $db->quote('*'),
                    $db->quote('New Learning Journey Assigned: {{journey.title}}'),
                    $db->quote(self::getNotificationEmailBody()),
                    $db->quote('{}'),
                    1,
                ]));
            $db->setQuery($query);
            $db->execute();

            return $templateId;

        } catch (\Exception $e) {
            return 0;
        }
    }

    /**
     * Send a "journey assigned" notification email to a single user.
     * Silently swallows errors so a notification failure never blocks
     * the assignment itself.
     *
     * @param int $journeyId
     * @param int $userId
     *
     * @return void
     */
    protected static function sendJourneyAssignedNotification($journeyId, $userId)
    {
        try {
            // Load the TJNotifications library (jimport removed in J5)
            $tjLibPath = JPATH_LIBRARIES . '/techjoomla/tjnotifications/tjnotifications.php';
            if (!class_exists('Tjnotifications') && is_file($tjLibPath)) {
                require_once $tjLibPath;
            }

            if (!class_exists('Tjnotifications')) {
                return;
            }

            // Auto-seed template if not yet in DB
            if (!self::ensureNotificationTemplate()) {
                return;
            }

            // Fetch journey record
            $db = Factory::getDbo();
            $query = $db->getQuery(true)
                ->select($db->quoteName(['id', 'title', 'description']))
                ->from($db->quoteName('#__tjlms_journey'))
                ->where($db->quoteName('id') . ' = ' . (int) $journeyId);
            $db->setQuery($query);
            $journey = $db->loadObject();

            if (!$journey) {
                return;
            }

            // Fetch user
            $user = Factory::getUser((int) $userId);

            if (!$user || !$user->id || empty($user->email)) {
                return;
            }

            // ── Build replacement tag namespaces ─────────────────────────
            $replacements          = new \stdClass;
            $replacements->journey = $journey;
            $replacements->user    = $user;

            $site        = new \stdClass;
            $site->name  = Factory::getConfig()->get('sitename');
            $site->url   = rtrim(Uri::root(), '/');
            $replacements->site = $site;

            // ── Recipients ───────────────────────────────────────────────
            // JUser object  → resolved via #__tjnotifications_subscriptions
            // 'email' array → direct fallback (always delivered)
            $recipients = [
                $user,
                'email' => ['to' => [$user->email]],
            ];

            $options = new \Joomla\Registry\Registry;

            Tjnotifications::send('com_tjlms', 'journey_assigned', $recipients, $replacements, $options);

        } catch (\Throwable $e) {
            // Notification failure must not surface to the user as an error
        }
    }

    // ────────────────────────────────────────────────────────────────────

    /**
     * Remove a user from a journey (for AJAX).
     *
     * @return \Joomla\CMS\Response\JsonResponse
     */
    public static function removeAssignedUserAjax()
    {
        try {
            self::validateWriteRequest();

            $app = Factory::getApplication();
            $input = $app->input;

            if (strpos($input->server->getString('CONTENT_TYPE', ''), 'application/json') !== false) {
                $json = json_decode(file_get_contents('php://input'), true);
                $journeyId = isset($json['journey_id']) ? (int) $json['journey_id'] : 0;
                $userId = isset($json['user_id']) ? (int) $json['user_id'] : 0;
            } else {
                $journeyId = $input->getInt('journey_id');
                $userId = $input->getInt('user_id');
            }

            if (!$journeyId || !$userId) {
                return new JsonResponse(['success' => false, 'message' => 'Invalid journey or user.']);
            }

            $db = Factory::getDbo();
            $query = $db->getQuery(true)
                ->delete($db->quoteName('#__tjlms_user_journey'))
                ->where($db->quoteName('journeyid') . ' = ' . $journeyId)
                ->where($db->quoteName('userid') . ' = ' . $userId);
            $db->setQuery($query);
            $db->execute();

            return new JsonResponse(['success' => true, 'message' => 'User removed from journey.']);
        } catch (\Exception $e) {
            return new JsonResponse(['success' => false, 'message' => $e->getMessage()]);
        }
    }
}
