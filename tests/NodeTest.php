<?php namespace NiaInteractive\Academy\Tests;

use NiaInteractive\Academy\Models\Category;
use NiaInteractive\Academy\Models\Course;
use NiaInteractive\Academy\Models\Node;
use October\Rain\Exception\ValidationException;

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
}
