<?php
defined('_JEXEC') or die;

require_once __DIR__ . '/helper.php';

$moduleId = $module->id;
$params = $module->params;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['title'], $_POST['courses'])) {
    $db = JFactory::getDbo();
    $query = $db->getQuery(true);

    $title = htmlspecialchars($_POST['title']);
    $description = htmlspecialchars($_POST['description']);
    $courses = htmlspecialchars($_POST['courses']); // JSON string

    // Insert into the journey table
    $columns = ['title', 'description', 'courses'];
    $values = $db->quote($title) . ', ' . $db->quote($description) . ', ' . $db->quote($courses);

    $query
        ->insert($db->quoteName('#__tjlms_journey'))
        ->columns($db->quoteName($columns))
        ->values($values);

    try {
        $db->setQuery($query);
        $db->execute();
        JFactory::getApplication()->enqueueMessage('Journey saved successfully!', 'message');
    } catch (Exception $e) {
        JFactory::getApplication()->enqueueMessage('Error saving journey: ' . $e->getMessage(), 'error');
    }
}

$availableCourses = ModCourseJourneyHelper::getAvailableCourses();
require JModuleHelper::getLayoutPath('mod_course_journey', $params->get('layout', 'default'));
