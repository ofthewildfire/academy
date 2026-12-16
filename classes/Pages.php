<?php namespace NiaInteractive\Academy\Classes;

use NiaInteractive\Academy\Models\Settings;

class Pages
{
    protected static $defaults = [
        'catalog_page' => 'catalog',
        'category_page' => 'category',
        'course_page' => 'course',
        'lesson_page' => 'lesson',
        'my_courses_page' => 'my-courses',
        'login_page' => 'login',
        'facilitator_dashboard_page' => 'manage',
        'course_management_page' => 'manage-course',
    ];

    public static function name($key)
    {
        return Settings::get($key) ?: (static::$defaults[$key] ?? $key);
    }


}
