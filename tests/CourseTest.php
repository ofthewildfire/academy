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

    public function testTitleCannotExceed255Characters()
    {
        $this->expectException(ModelException::class);

        $this->makeCourse(str_repeat('a', 256));
    }

    public function testBriefCannotExceed300Characters()
    {
        $this->expectException(ModelException::class);

        Course::create([
            'title' => 'Example Course',
            'category_id' => $this->category->id,
            'brief' => str_repeat('a', 301),
        ]);
    }

    public function testCategoryMustExist()
    {
        $this->expectException(ModelException::class);

        Course::create([
            'title' => 'Example Course',
            'category_id' => $this->category->id + 10000,
        ]);
    }

    public function testSortOrderMustBeAnInteger()
    {
        $this->expectException(ModelException::class);

        Course::create([
            'title' => 'Example Course',
            'category_id' => $this->category->id,
            'sort_order' => 'invalid',
        ]);
    }

    public function testMaximumFieldLengthsAreAccepted()
    {
        $course = Course::create([
            'title' => str_repeat('a', 255),
            'category_id' => $this->category->id,
            'brief' => str_repeat('b', 300),
        ]);

        $this->assertEquals(255, strlen($course->fresh()->title));
        $this->assertEquals(300, strlen($course->fresh()->brief));
    }

    public function testSortOrderCannotBeNull()
    {
        $this->expectException(ModelException::class);

        Course::create([
            'title' => 'Example Course',
            'category_id' => $this->category->id,
            'sort_order' => null,
        ]);
    }

    public function testDescriptionIsSanitized()
    {
        $course = Course::create([
            'title' => 'Example Course',
            'category_id' => $this->category->id,
            'description' => '<p>Hello <strong>World</strong></p><script>alert(1)</script>',
        ]);

        $description = $course->fresh()->description;

        $this->assertStringContainsString('<strong>World</strong>', $description);
        $this->assertStringNotContainsString('<script', $description);
    }

    public function testUnsafeHtmlAttributesAreRemoved()
    {
        $course = Course::create([
            'title' => 'Example Course',
            'category_id' => $this->category->id,
            'description' => '<p onclick="alert(1)">Hello World</p>',
        ]);

        $description = $course->fresh()->description;

        $this->assertStringContainsString('<p>Hello World</p>', $description);
        $this->assertStringNotContainsString('onclick', $description);
    }

    public function testUnsafeLinksAreRemoved()
    {
        $course = Course::create([
            'title' => 'Example Course',
            'category_id' => $this->category->id,
            'description' => '<a href="javascript:alert(1)">Unsafe</a><a href="https://example.com">Safe</a>',
        ]);

        $description = $course->fresh()->description;

        $this->assertStringNotContainsString('javascript:', $description);
        $this->assertStringContainsString('href="https://example.com"', $description);
    }

    public function testDescriptionIsSanitizedOnUpdate()
    {
        $course = Course::create([
            'title' => 'Example Course',
            'category_id' => $this->category->id,
            'description' => '<p>Original description</p>',
        ]);

        $course->description = '<p>Updated description</p><script>alert(1)</script>';
        $course->save();

        $description = $course->fresh()->description;

        $this->assertStringContainsString('<p>Updated description</p>', $description);
        $this->assertStringNotContainsString('<script', $description);
    }

    public function testDescriptionCanBeNull()
    {
        $course = Course::create([
            'title' => 'Example Course',
            'category_id' => $this->category->id,
            'description' => null,
        ]);

        $this->assertNull($course->fresh()->description);
    }


}
