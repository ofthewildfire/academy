<?php namespace NiaInteractive\Academy\Tests;

use NiaInteractive\Academy\Classes\AccessLevel;
use NiaInteractive\Academy\Classes\CatalogBuilder;
use NiaInteractive\Academy\Classes\Visibility;
use NiaInteractive\Academy\Models\Category;
use NiaInteractive\Academy\Models\Course;
use NiaInteractive\Academy\Models\Enrollment;

require_once __DIR__ . '/AcademyTest.php';

class CatalogBuilderTest extends AcademyTest
{
    protected $first;
    protected $second;

    public function setUp(): void
    {
        parent::setUp();

        $this->first = Category::create(['name' => 'Foundations', 'sort_order' => 1]);
        $this->second = Category::create(['name' => 'Practice', 'sort_order' => 2]);
    }

    protected function makeCourse($category, $title, $visibility, $active = true)
    {
        return Course::create([
            'category_id' => $category->id,
            'title' => $title,
            'visibility' => $visibility,
            'is_active' => $active,
        ])->fresh();
    }

    protected function titles(array $groups)
    {
        $titles = [];

        foreach ($groups as $group) {
            foreach ($group['courses'] as $item) {
                $titles[] = $item['course']->title;
            }
        }

        return $titles;
    }

    public function testShowsPublicAndListedCourses()
    {
        $this->makeCourse($this->first, 'Public course', Visibility::PUBLIC);
        $this->makeCourse($this->first, 'Listed course', Visibility::LISTED);

        $groups = (new CatalogBuilder)->forViewer(null, false);

        $this->assertEquals(['Listed course', 'Public course'], $this->titles($groups));
    }

    public function testPrivateCoursesAreNotListed()
    {
        $this->makeCourse($this->first, 'Public course', Visibility::PUBLIC);
        $this->makeCourse($this->first, 'Private course', Visibility::PRIVATE);

        $groups = (new CatalogBuilder)->forViewer(null, false);

        $this->assertEquals(['Public course'], $this->titles($groups));
    }

    public function testPrivateCoursesAreNotListedEvenForEnrolledUsers()
    {
        $course = $this->makeCourse($this->first, 'Private course', Visibility::PRIVATE);
        Enrollment::create(['course_id' => $course->id, 'user_id' => 11]);

        $groups = (new CatalogBuilder)->forViewer(11, false);

        $this->assertEquals([], $this->titles($groups));
    }

    public function testArchivedCoursesAreNotListed()
    {
        $this->makeCourse($this->first, 'Active course', Visibility::PUBLIC);
        $this->makeCourse($this->first, 'Archived course', Visibility::PUBLIC, false);

        $groups = (new CatalogBuilder)->forViewer(null, false);

        $this->assertEquals(['Active course'], $this->titles($groups));
    }

    public function testCoursesAreGroupedByCategoryInOrder()
    {
        $this->makeCourse($this->second, 'Practice course', Visibility::PUBLIC);
        $this->makeCourse($this->first, 'Foundations course', Visibility::PUBLIC);

        $groups = (new CatalogBuilder)->forViewer(null, false);

        $this->assertEquals(
            ['Foundations', 'Practice'],
            [$groups[0]['category']->name, $groups[1]['category']->name]
        );
    }

    public function testEmptyAndInactiveCategoriesAreOmitted()
    {
        $inactive = Category::create(['name' => 'Hidden category', 'is_active' => false]);
        $this->makeCourse($inactive, 'In hidden category', Visibility::PUBLIC);
        $this->makeCourse($this->first, 'Visible course', Visibility::PUBLIC);

        $groups = (new CatalogBuilder)->forViewer(null, false);

        $this->assertCount(1, $groups);
        $this->assertEquals('Foundations', $groups[0]['category']->name);
    }

    public function testPublicCourseIsReadable()
    {
        $this->makeCourse($this->first, 'Public course', Visibility::PUBLIC);

        $groups = (new CatalogBuilder)->forViewer(null, false);

        $this->assertEquals(AccessLevel::READ, $groups[0]['courses'][0]['level']);
    }

    public function testListedCourseIsLockedForVisitorsAndOpenWhenEnrolled()
    {
        $course = $this->makeCourse($this->first, 'Listed course', Visibility::LISTED);
        Enrollment::create(['course_id' => $course->id, 'user_id' => 11]);

        $visitor = (new CatalogBuilder)->forViewer(null, false);
        $enrolled = (new CatalogBuilder)->forViewer(11, false);

        $this->assertEquals(AccessLevel::CARD, $visitor[0]['courses'][0]['level']);
        $this->assertEquals(AccessLevel::READ, $enrolled[0]['courses'][0]['level']);
    }

    public function testCanBeLimitedToOneCategory()
    {
        $this->makeCourse($this->first, 'Foundations course', Visibility::PUBLIC);
        $this->makeCourse($this->second, 'Practice course', Visibility::PUBLIC);

        $groups = (new CatalogBuilder)->forViewer(null, false, $this->second->slug);

        $this->assertEquals(['Practice course'], $this->titles($groups));
    }


//    Visibility rule #4

    public function testSignedInCourseIsNotListedForAVisitor()
    {
        $this->makeCourse($this->first, 'Signed in course', Visibility::SIGNEDIN);

        $groups = (new CatalogBuilder)->forViewer(null, false);

        $this->assertEquals([], $this->titles($groups));
    }

    public function testSignedInCourseIsAnEnrollmentNeededCardForASignedInUser()
    {
        $this->makeCourse($this->first, 'Signed in course', Visibility::SIGNEDIN);

        $groups = (new CatalogBuilder)->forViewer(11, false);

        $this->assertEquals(['Signed in course'], $this->titles($groups));
        $this->assertEquals(AccessLevel::CARD, $groups[0]['courses'][0]['level']);
    }

    public function testSignedInCourseIsReadableForAnEnrolledUser()
    {
        $course = $this->makeCourse($this->first, 'Signed in course', Visibility::SIGNEDIN);
        Enrollment::create(['course_id' => $course->id, 'user_id' => 11]);

        $groups = (new CatalogBuilder)->forViewer(11, false);

        $this->assertEquals(['Signed in course'], $this->titles($groups));
        $this->assertEquals(AccessLevel::READ, $groups[0]['courses'][0]['level']);
    }
}
