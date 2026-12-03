<?php namespace NiaInteractive\Academy\Tests;

use NiaInteractive\Academy\Classes\NodeType;
use NiaInteractive\Academy\Models\Category;
use NiaInteractive\Academy\Models\Course;
use NiaInteractive\Academy\Models\Enrollment;
use NiaInteractive\Academy\Models\LessonView;
use NiaInteractive\Academy\Models\Node;
use NiaInteractive\Academy\Models\Organization;
use October\Rain\Exception\ApplicationException;

require_once __DIR__ . '/AcademyTest.php';

class DeletionGuardTest extends AcademyTest
{
    protected $course;

    public function setUp(): void
    {
        parent::setUp();

        $category = Category::create(['name' => 'Guard']);
        $this->course = Course::create(['category_id' => $category->id, 'title' => 'Guarded course']);
    }

    protected function makeLesson($title = 'A lesson', $parentId = null)
    {
        $data = ['type' => NodeType::LESSON, 'title' => $title];

        if ($parentId) {
            $data['parent_id'] = $parentId;
        }
        else {
            $data['course_id'] = $this->course->id;
        }

        return Node::create($data);
    }

    protected function assertRefused($model)
    {
        try {
            $model->delete();
            $this->fail('The delete should have been refused.');
        }
        catch (ApplicationException $e) {
            $this->assertTrue($model->newQuery()->where('id', $model->id)->exists());
        }
    }

    public function testCourseWithAnEnrollmentCannotBeDeleted()
    {
        Enrollment::create(['course_id' => $this->course->id, 'user_id' => 11]);

        $this->assertRefused($this->course);
    }

    public function testCourseWithNothingAttachedCanBeDeleted()
    {
        $this->course->delete();

        $this->assertEquals(0, Course::where('id', $this->course->id)->count());
    }

    public function testLessonThatIsViewedCannotBeDeleted()
    {
        $lesson = $this->makeLesson();
        LessonView::create(['user_id' => 11, 'node_id' => $lesson->id]);

        $this->assertRefused($lesson);
    }

    public function testCourseWithAViewedLessonCannotBeDeleted()
    {
        $lesson = $this->makeLesson();
        LessonView::create(['user_id' => 11, 'node_id' => $lesson->id]);

        $this->assertRefused($this->course);
    }

    public function testLessonWithNoViewCanBeDeleted()
    {
        $lesson = $this->makeLesson();

        $lesson->delete();

        $this->assertEquals(0, Node::where('id', $lesson->id)->count());
    }

    public function testCourseWithAnOrganizationEnrollmentCannotBeDeleted()
    {
        $org = Organization::create(['name' => 'Guard org']);
        Enrollment::create(['course_id' => $this->course->id, 'organization_id' => $org->id]);

        $this->assertRefused($this->course);
    }

    public function testSectionWithAViewedLessonCannotBeDeleted()
    {
        $section = Node::create([
            'course_id' => $this->course->id,
            'type' => NodeType::SECTION,
            'title' => 'Week 1',
        ]);
        $lesson = $this->makeLesson('Child', $section->id);
        LessonView::create(['user_id' => 11, 'node_id' => $lesson->id]);

        $this->assertRefused($section);
    }

    public function testCourseWithAnEnrollmentCanStillBeArchived()
    {
        Enrollment::create(['course_id' => $this->course->id, 'user_id' => 11]);

        $this->course->is_active = false;
        $this->course->save();

        $this->assertEquals(0, (int) $this->course->fresh()->is_active);
    }

    public function testEnrollmentCanAlwaysBeDeleted()
    {
        $lesson = $this->makeLesson();
        LessonView::create(['user_id' => 11, 'node_id' => $lesson->id]);
        $enrollment = Enrollment::create(['course_id' => $this->course->id, 'user_id' => 11]);

        $enrollment->delete();

        $this->assertEquals(0, Enrollment::count());
    }
}
