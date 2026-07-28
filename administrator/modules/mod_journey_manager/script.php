<?php

// Ensure the file is accessed through Joomla
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Response\JsonResponse;

// Set the Content-Type header to JSON
header('Content-Type: application/json; charset=utf-8');

// Check if the request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo new JsonResponse(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

try {
    // Retrieve the JSON input
    $input = json_decode(file_get_contents('php://input'), true);

    // Validate input
    if (!isset($input['title'], $input['description'], $input['courses'])) {
        echo new JsonResponse(['success' => false, 'message' => 'Invalid input.']);
        exit;
    }

    // Get input values
    $title = $input['title'];
    $description = $input['description'];
    $courses = json_encode($input['courses']);

    // Initialize Joomla Database
    $db = Factory::getDbo();
    $query = $db->getQuery(true);

    // Prepare insert query
    $columns = ['title', 'description', 'courses'];
    $values = [
        $db->quote($title),
        $db->quote($description),
        $db->quote($courses),
    ];

    $query
        ->insert($db->quoteName('#__tjlms_journey')) // Replace with your actual table name
        ->columns($db->quoteName($columns))
        ->values(implode(',', $values));

    // Execute the query
    $db->setQuery($query);
    $db->execute();

    // Send success response
    echo new JsonResponse(['success' => true, 'message' => 'Journey saved successfully.']);
} catch (Exception $e) {
    // Handle exceptions and send error response
    echo new JsonResponse(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}
exit;
