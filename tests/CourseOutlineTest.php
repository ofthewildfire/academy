<?php namespace NiaInteractive\Academy\Tests;

use NiaInteractive\Academy\Classes\CourseOutline;
use NiaInteractive\Academy\Models\Category;
use NiaInteractive\Academy\Models\Course;
use NiaInteractive\Academy\Models\Node;

require_once __DIR__ . '/AcademyTest.php';

class CourseOutlineTest extends AcademyTest
{
    protected $course;
    protected $welcome;
    protected $week2;
    protected $b;
    protected $d;
    protected $wrap;
    protected $hidden;

    public function setUp(): void
    {
        parent::setUp();

        $category = Category::create(['name' => 'Outline']);
        $this->course = Course::create(['category_id' => $category->id, 'title' => 'Outline course']);
        $id = $this->course->id;

        $this->welcome = Node::create(['course_id' => $id, 'type' => 'lesson', 'title' => 'Welcome', 'sort_order' => 1]);
        $week1 = Node::create(['course_id' => $id, 'type' => 'section', 'title' => 'Week 1', 'sort_order' => 2]);
        Node::create(['parent_id' => $week1->id, 'type' => 'lesson', 'title' => 'A', 'sort_order' => 1]);
        $this->b = Node::create(['parent_id' => $week1->id, 'type' => 'lesson', 'title' => 'B', 'sort_order' => 2]);
        Node::create(['parent_id' => $week1->id, 'type' => 'lesson', 'title' => 'C archived', 'sort_order' => 3, 'is_active' => false]);
        $this->week2 = Node::create(['course_id' => $id, 'type' => 'section', 'title' => 'Week 2', 'sort_order' => 3]);
        $this->d = Node::create(['parent_id' => $this->week2->id, 'type' => 'lesson', 'title' => 'D', 'sort_order' => 1]);
        $this->wrap = Node::create(['course_id' => $id, 'type' => 'lesson', 'title' => 'Wrap up', 'sort_order' => 4]);
        $this->hidden = Node::create(['course_id' => $id, 'type' => 'lesson', 'title' => 'Hidden', 'sort_order' => 5, 'is_active' => false]);
        Node::create(['course_id' => $id, 'type' => 'section', 'title' => 'Week 3 empty', 'sort_order' => 6]);
    }

    protected function outline()
    {
        return new CourseOutline($this->course);
    }

    public function testLessonsAreInReadingOrder()
    {
        $titles = $this->outline()->lessons()->pluck('title')->all();

        $this->assertEquals(['Welcome', 'A', 'B', 'D', 'Wrap up'], $titles);
    }

    public function testCountIncludesActiveLessonsOnly()
    {
        $this->assertEquals(5, $this->outline()->count());
    }

    public function testFirstLessonHasNoPrevious()
    {
        $this->assertNull($this->outline()->previous($this->welcome));
    }

    public function testNextAndPreviousCrossSections()
    {
        $outline = $this->outline();

        $this->assertEquals('A', $outline->next($this->welcome)->title);
        $this->assertEquals('D', $outline->next($this->b)->title);
        $this->assertEquals('B', $outline->previous($this->d)->title);
    }

    public function testLastLessonHasNoNext()
    {
        $this->assertNull($this->outline()->next($this->wrap));
    }

    public function testArchivedLessonIsNotInTheOutline()
    {
        $this->assertNull($this->outline()->next($this->hidden));
    }

    public function testArchivedSectionHidesItsLessons()
    {
        $this->week2->is_active = false;
        $this->week2->save();

        $outline = $this->outline();

        $this->assertEquals(['Welcome', 'A', 'B', 'Wrap up'], $outline->lessons()->pluck('title')->all());
        $this->assertEquals('Wrap up', $outline->next($this->b)->title);
    }

    public function testCurriculumReturnsRootNodesInOrder()
    {
        $curriculum = $this->outline()->curriculum();

        $this->assertEquals(
            ['Welcome', 'Week 1', 'Week 2', 'Wrap up', 'Hidden', 'Week 3 empty'],
            $curriculum->pluck('node.title')->all()
        );
    }

    public function testCurriculumIncludesArchivedChildren()
    {
        $curriculum = $this->outline()->curriculum();

        $section = $curriculum->firstWhere('node.title', 'Week 1');

        $this->assertEquals(
            ['A', 'B', 'C archived'],
            $section['children']->pluck('title')->all()
        );
    }

    public function testCurriculumIncludesArchivedSections()
    {
        $this->week2->is_active = false;
        $this->week2->save();

        $curriculum = $this->outline()->curriculum();

        $section = $curriculum->firstWhere('node.title', 'Week 2');

        $this->assertFalse((bool) $section['node']->is_active);

        $this->assertEquals(
            ['D'],
            $section['children']->pluck('title')->all()
        );
    }
}
