<?php namespace NiaInteractive\Academy\Tests;

use NiaInteractive\Academy\Classes\Visibility;
use October\Rain\Exception\ValidationException;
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

    public function testTitleIsRequired()
    {
        $this->expectException(ModelException::class);

        Course::create(['category_id' => $this->category->id]);
    }

    public function testCategoryIsRequired()
    {
        $this->expectException(ModelException::class);

        Course::create(['title' => 'No category']);
    }

    public function testVisibilityDefaultsToPrivate()
    {
        $course = $this->makeCourse('Default visibility');

        $this->assertEquals(Visibility::PRIVATE, $course->fresh()->visibility);
    }

    public function testUnknownVisibilityIsRefused()
    {
        $this->expectException(ValidationException::class);

        Course::create([
            'category_id' => $this->category->id,
            'title' => 'Odd visibility',
            'visibility' => 'secret',
        ]);
    }

    public function testOwnerIsOptional()
    {
        $course = Course::create(['category_id' => $this->category->id, 'title' => 'Academy-wide']);

        $this->assertNull($course->fresh()->organization_id);
    }


//    BBivisbily rule #4

    public function testSignedInVisibilityIsAccepted()
    {
        $course = Course::create([
            'category_id' => $this->category->id,
            'title' => 'Signed in only',
            'visibility' => Visibility::SIGNEDIN,
        ]);

        $this->assertEquals(Visibility::SIGNEDIN, $course->fresh()->visibility);
    }

    public function testVisibilityOptionsOfferSignedIn()
    {
        $this->assertArrayHasKey(Visibility::SIGNEDIN, (new Course)->getVisibilityOptions());
    }
}
