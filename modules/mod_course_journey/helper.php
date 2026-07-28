<?php
defined('_JEXEC') or die;

class ModCourseJourneyHelper
{
    public static function getAvailableCourses()
    {
        return [
            ['id' => 1, 'title' => 'Introduction to AI'],
            ['id' => 2, 'title' => 'Python Basics'],
            ['id' => 3, 'title' => 'Advanced Python'],
            ['id' => 4, 'title' => 'AI in LMS']
        ];
    }
}
