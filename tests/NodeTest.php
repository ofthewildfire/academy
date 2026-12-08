<?php namespace NiaInteractive\Academy\Tests;

use NiaInteractive\Academy\Models\Category;
use NiaInteractive\Academy\Models\Course;
use NiaInteractive\Academy\Models\Node;
use October\Rain\Exception\ValidationException;
use NiaInteractive\Academy\Classes\Visibility;

require_once __DIR__ . '/AcademyTest.php';

class NodeTest extends AcademyTest
{
    protected $course;
    protected $otherCourse;
    protected $section;

    public function setUp(): void
    {
        parent::setUp();

        $category = Category::create(['name' => 'Nodes']);
        $this->course = Course::create(['category_id' => $category->id, 'title' => 'Course One']);
        $this->otherCourse = Course::create(['category_id' => $category->id, 'title' => 'Course Two']);
        $this->section = Node::create(['course_id' => $this->course->id, 'type' => 'section', 'title' => 'Week 1']);
    }

    public function testLessonTakesTheCourseOfItsSection()
    {
        $lesson = Node::create(['parent_id' => $this->section->id, 'type' => 'lesson', 'title' => 'Lesson A']);

        $this->assertEquals($this->course->id, $lesson->course_id);
    }

    public function testLessonWithAnotherCourseIsRefused()
    {
        $this->expectException(ValidationException::class);

        Node::create([
            'course_id' => $this->otherCourse->id,
            'parent_id' => $this->section->id,
            'type' => 'lesson',
            'title' => 'Bad',
        ]);
    }

    public function testSectionUnderASectionIsRefused()
    {
        $this->expectException(ValidationException::class);

        Node::create([
            'course_id' => $this->course->id,
            'parent_id' => $this->section->id,
            'type' => 'section',
            'title' => 'Nested',
        ]);
    }

    public function testLessonUnderALessonIsRefused()
    {
        $lesson = Node::create(['parent_id' => $this->section->id, 'type' => 'lesson', 'title' => 'Lesson A']);

        $this->expectException(ValidationException::class);

        Node::create([
            'course_id' => $this->course->id,
            'parent_id' => $lesson->id,
            'type' => 'lesson',
            'title' => 'Under a lesson',
        ]);
    }

    public function testTopLevelNodeCannotMoveToAnotherCourse()
    {
        $this->section->course_id = $this->otherCourse->id;

        $this->expectException(ValidationException::class);

        $this->section->save();
    }

    public function testBadTypeIsRefused()
    {
        $this->expectException(ValidationException::class);

        Node::create(['course_id' => $this->course->id, 'type' => 'chapter', 'title' => 'Wrong type']);
    }

    public function testNodeWithoutParentOrCourseIsRefused()
    {
        $this->expectException(ValidationException::class);

        Node::create(['type' => 'lesson', 'title' => 'No course']);
    }

    public function testLessonBodyKeepsIframeAndCodeBlockUntouched()
    {
        $html = '<p>Intro</p><iframe src="https://example.com/embed" width="560" height="315"></iframe><pre><code>&lt;div&gt;</code></pre>';

        $lesson = Node::create([
            'parent_id' => $this->section->id,
            'type' => 'lesson',
            'title' => 'Embeds',
            'content' => $html,
        ]);

        $this->assertEquals($html, $lesson->fresh()->content);
    }

    public function testLessonVisibilityCanBeLeftToInherit()
    {
        $lesson = Node::create([
            'parent_id' => $this->section->id,
            'type' => 'lesson',
            'title' => 'Inherits',
        ]);

        $this->assertNull($lesson->fresh()->visibility);
    }

    public function testUnknownVisibilityIsRefused()
    {
        $this->expectException(ValidationException::class);

        Node::create([
            'parent_id' => $this->section->id,
            'type' => 'lesson',
            'title' => 'Odd visibility',
            'visibility' => 'secret',
        ]);
    }

    public function testBlankVisibilityIsStoredAsNull()
    {
        $lesson = Node::create([
            'parent_id' => $this->section->id,
            'type' => 'lesson',
            'title' => 'Blank visibility',
            'visibility' => '',
        ]);

        $this->assertNull($lesson->fresh()->visibility);
    }


//    Visibility #4

    public function testLessonAcceptsTheSignedInVisibility()
    {
        $lesson = Node::create([
            'parent_id' => $this->section->id,
            'type' => 'lesson',
            'title' => 'Signed in lesson',
            'visibility' => Visibility::SIGNEDIN,
        ]);

        $this->assertEquals(Visibility::SIGNEDIN, $lesson->fresh()->visibility);
    }

    public function testVisibilityOptionsOfferSignedIn()
    {
        $this->assertArrayHasKey(Visibility::SIGNEDIN, (new Node)->getVisibilityOptions());
    }


    public function testSectionsAreScopedToTheCurrentCourse()
    {
        Node::create([
            'course_id' => $this->otherCourse->id,
            'type' => 'section',
            'title' => 'Other Course Section',
        ]);

        $sections = Node::sectionsForCourse($this->course->id)
            ->pluck('id')
            ->all();

        $this->assertEquals([$this->section->id], $sections);
    }

    public function testSectionsForCourseExcludesLessons()
    {
        Node::create([
            'course_id' => $this->course->id,
            'type' => 'lesson',
            'title' => 'Standalone Lesson',
        ]);

        $sections = Node::sectionsForCourse($this->course->id)
            ->pluck('id')
            ->all();

        $this->assertEquals([$this->section->id], $sections);
    }

    public function testSectionsForCourseReturnsEmptyWhenNoSectionsExist()
    {
        $sections = Node::sectionsForCourse($this->otherCourse->id)
            ->get();

        $this->assertTrue($sections->isEmpty());
    }
}
