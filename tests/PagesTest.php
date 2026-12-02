<?php namespace NiaInteractive\Academy\Tests;

use NiaInteractive\Academy\Classes\Pages;
use NiaInteractive\Academy\Models\Settings;

require_once __DIR__ . '/AcademyTest.php';

class PagesTest extends AcademyTest
{
    public function setUp(): void
    {
        parent::setUp();

        Settings::clearInternalCache();
    }

    public function testDefaultsApplyWhenNothingIsChosen()
    {
        $this->assertEquals('course', Pages::name('course_page'));
        $this->assertEquals('my-courses', Pages::name('my_courses_page'));
    }

    public function testAChosenPageWins()
    {
        Settings::set('course_page', 'academy-course');

        $this->assertEquals('academy-course', Pages::name('course_page'));
    }

    public function testAnEmptyChoiceFallsBackToTheDefault()
    {
        Settings::set('lesson_page', '');

        $this->assertEquals('lesson', Pages::name('lesson_page'));
    }
}
