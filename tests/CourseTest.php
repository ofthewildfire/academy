<?php namespace NiaInteractive\Academy\Tests;

use NiaInteractive\Academy\Models\Category;
use NiaInteractive\Academy\Models\Course;
use October\Rain\Database\ModelException;

require_once __DIR__ . '/AcademyTest.php';

class CourseTest extends AcademyTest
{
    protected $category;
    public function setUp(): void
    {
        parent::setUp();

        $this->category = Category::create(['name' => 'Courses']);
    }

    protected function makeCourse($title)
    {
        return Course::create(['category_id' => $this->category->id, 'title' => $title]);
    }

    public function testSlugIsGenerated()
    {
        $course = $this->makeCourse('Intro to Organizing');

        $this->assertEquals('intro-to-organizing', $course->slug);
    }

    public function testTwoCoursesWithTheSameTitleGetASuffix()
    {
        $first = $this->makeCourse('Intro to Organizing');
        $second = $this->makeCourse('Intro to Organizing');

        $this->assertEquals('intro-to-organizing', $first->slug);
        $this->assertEquals('intro-to-organizing-2', $second->slug);
    }

    public function testChangingTheTitleKeepsTheSlug()
    {
        $course = $this->makeCourse('Intro to Organizing');
        $course->title = 'Something else';
        $course->save();

        $this->assertEquals('intro-to-organizing', $course->fresh()->slug);
    }

    public function testTakenSlugIsRefused()
    {
        $first = $this->makeCourse('Intro to Organizing');
        $second = $this->makeCourse('Intro to Organizing');
        $second->slug = $first->slug;

        $this->expectException(ModelException::class);

        $second->save();
    }
}
