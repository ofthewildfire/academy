<?php namespace NiaInteractive\Academy\Tests;

use NiaInteractive\Academy\Classes\LoremSeeder;
use NiaInteractive\Academy\Models\Category;
use NiaInteractive\Academy\Models\Course;
use NiaInteractive\Academy\Models\Node;

require_once __DIR__ . '/AcademyTest.php';

class LoremSeederTest extends AcademyTest
{
    public function testItBuildsTwelveCoursesWithSevenNodesEach()
    {
        LoremSeeder::run();

        $this->assertEquals(3, Category::count());
        $this->assertEquals(12, Course::count());
        $this->assertEquals(84, Node::count());
    }

    public function testTheCourseCountCanBeChanged()
    {
        LoremSeeder::run(['courses' => 5]);

        $this->assertEquals(5, Course::count());
    }

    public function testRunningTwiceDoesNotDuplicate()
    {
        LoremSeeder::run();
        LoremSeeder::run();

        $this->assertEquals(12, Course::count());
    }

    public function testRemoveLeavesNothingBehind()
    {
        LoremSeeder::run();
        LoremSeeder::remove();

        $this->assertEquals(0, Category::count());
        $this->assertEquals(0, Course::count());
        $this->assertEquals(0, Node::count());
    }
}
