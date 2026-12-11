<?php namespace NiaInteractive\Academy\Tests;

use NiaInteractive\Academy\Classes\MemberRole;
use NiaInteractive\Academy\Classes\MyCoursesBuilder;
use NiaInteractive\Academy\Classes\NodeType;
use NiaInteractive\Academy\Classes\Visibility;
use NiaInteractive\Academy\Models\Category;
use NiaInteractive\Academy\Models\Course;
use NiaInteractive\Academy\Models\Enrollment;
use NiaInteractive\Academy\Models\LessonView;
use NiaInteractive\Academy\Models\Node;
use NiaInteractive\Academy\Models\Organization;
use NiaInteractive\Academy\Models\OrganizationMember;

require_once __DIR__ . '/AcademyTest.php';

class MyCoursesBuilderTest extends AcademyTest
{
    protected $category;
    protected $user;
    public function setUp(): void
    {
        parent::setUp();

        $this->category = Category::create(['name' => 'Mine']);
        $this->user = $this->createUser();
    }

    protected function makeCourse($title, $visibility = Visibility::PRIVATE, $active = true)
    {
        return Course::create([
            'category_id' => $this->category->id,
            'title' => $title,
            'visibility' => $visibility,
            'is_active' => $active,
        ])->fresh();
    }

    protected function makeLesson($course, $title, $active = true)
    {
        return Node::create([
            'course_id' => $course->id,
            'type' => NodeType::LESSON,
            'title' => $title,
            'is_active' => $active,
        ]);
    }

    protected function titles(array $items)
    {
        return array_map(fn ($item) => $item['course']->title, $items);
    }

    public function testNoUserGivesNothing()
    {
        $this->makeCourse('A course');

        $this->assertEquals([], (new MyCoursesBuilder)->forUser(null));
    }

    public function testListsACourseEnrolledDirectlyEvenWhenPrivate()
    {
        $course = $this->makeCourse('Private course', Visibility::PRIVATE);
        Enrollment::create(['course_id' => $course->id, 'user_id' => $this->user->id]);

        $items = (new MyCoursesBuilder)->forUser($this->user->id);

        $this->assertEquals(['Private course'], $this->titles($items));
    }

    public function testListsACourseEnrolledThroughAnOrganization()
    {
        $org = Organization::create(['name' => 'Org']);
        OrganizationMember::create(['organization_id' => $org->id, 'user_id' => $this->user->id, 'role' => MemberRole::MEMBER]);
        $course = $this->makeCourse('Org course');
        Enrollment::create(['course_id' => $course->id, 'organization_id' => $org->id]);

        $items = (new MyCoursesBuilder)->forUser($this->user->id);

        $this->assertEquals(['Org course'], $this->titles($items));
    }

    public function testRetiredOrganizationGivesNothing()
    {
        $org = Organization::create(['name' => 'Org', 'is_active' => false]);
        OrganizationMember::create(['organization_id' => $org->id, 'user_id' => $this->user->id, 'role' => MemberRole::MEMBER]);
        $course = $this->makeCourse('Org course');
        Enrollment::create(['course_id' => $course->id, 'organization_id' => $org->id]);

        $this->assertEquals([], (new MyCoursesBuilder)->forUser($this->user->id));
    }

    public function testACourseYouAreNotEnrolledInIsNotListed()
    {
        $this->makeCourse('Public course', Visibility::PUBLIC);

        $this->assertEquals([], (new MyCoursesBuilder)->forUser($this->user->id));
    }

    public function testArchivedCourseIsNotListed()
    {
        $course = $this->makeCourse('Old course', Visibility::PRIVATE, false);
        Enrollment::create(['course_id' => $course->id, 'user_id' => $this->user->id]);

        $this->assertEquals([], (new MyCoursesBuilder)->forUser($this->user->id));
    }

    public function testACourseEnrolledBothWaysIsListedOnce()
    {
        $org = Organization::create(['name' => 'Org']);
        OrganizationMember::create(['organization_id' => $org->id, 'user_id' => $this->user->id, 'role' => MemberRole::MEMBER]);
        $course = $this->makeCourse('Both ways');
        Enrollment::create(['course_id' => $course->id, 'organization_id' => $org->id]);
        Enrollment::create(['course_id' => $course->id, 'user_id' => $this->user->id]);

        $this->assertCount(1, (new MyCoursesBuilder)->forUser($this->user->id));
    }

    public function testProgressCountsReadableLessonsAndViewedOnes()
    {
        $course = $this->makeCourse('Progress course');
        Enrollment::create(['course_id' => $course->id, 'user_id' => $this->user->id]);
        $a = $this->makeLesson($course, 'Lesson A');
        $b = $this->makeLesson($course, 'Lesson B');
        $this->makeLesson($course, 'Lesson C');
        $this->makeLesson($course, 'Archived lesson', false);
        LessonView::create(['user_id' => $this->user->id, 'node_id' => $a->id]);
        LessonView::create(['user_id' => $this->user->id, 'node_id' => $b->id]);

        $items = (new MyCoursesBuilder)->forUser($this->user->id);

        $this->assertEquals(3, $items[0]['total']);
        $this->assertEquals(2, $items[0]['viewed']);
    }

    public function testOtherUsersViewsAreNotCounted()
    {
        $otherUser = $this->createUser('otheruser');
        $course = $this->makeCourse('Shared course');

        Enrollment::create([
            'course_id' => $course->id,
            'user_id' => $this->user->id,
        ]);

        $lesson = $this->makeLesson($course, 'Lesson A');

        LessonView::create([
            'user_id' => $otherUser->id,
            'node_id' => $lesson->id,
        ]);

        $items = (new MyCoursesBuilder)->forUser($this->user->id);

        $this->assertEquals(0, $items[0]['viewed']);
    }
}
