<?php namespace NiaInteractive\Academy\Tests;

use NiaInteractive\Academy\Classes\CourseViewer;
use NiaInteractive\Academy\Classes\NodeType;
use NiaInteractive\Academy\Classes\ProgressTracker;
use NiaInteractive\Academy\Classes\Visibility;
use NiaInteractive\Academy\Models\Category;
use NiaInteractive\Academy\Models\Course;
use NiaInteractive\Academy\Models\LessonView;
use NiaInteractive\Academy\Models\Node;

require_once __DIR__ . '/AcademyTest.php';

class ProgressTrackerTest extends AcademyTest
{
    protected $course;
    protected $lesson;

    public function setUp(): void
    {
        parent::setUp();

        $category = Category::create(['name' => 'Progress']);
        $this->course = Course::create([
            'category_id' => $category->id,
            'title' => 'Progress course',
            'visibility' => Visibility::PUBLIC,
        ])->fresh();
        $this->lesson = Node::create([
            'course_id' => $this->course->id,
            'type' => NodeType::LESSON,
            'title' => 'First lesson',
        ]);
    }

    protected function makeLesson($title, $visibility = null, $active = true)
    {
        return Node::create([
            'course_id' => $this->course->id,
            'type' => NodeType::LESSON,
            'title' => $title,
            'visibility' => $visibility,
            'is_active' => $active,
        ]);
    }

    protected function treeFor($userId)
    {
        return (new CourseViewer)->forSlug($this->course->slug, $userId, false)['tree'];
    }

    public function testFirstViewCreatesOneRow()
    {
        (new ProgressTracker)->markViewed(11, $this->lesson);

        $this->assertEquals(1, LessonView::where('user_id', 11)->where('node_id', $this->lesson->id)->count());
    }

    public function testSecondViewKeepsOneRowAndTheFirstTime()
    {
        $tracker = new ProgressTracker;
        $tracker->markViewed(11, $this->lesson);

        LessonView::where('user_id', 11)->update(['first_viewed_at' => '2020-01-01 10:00:00']);

        $tracker->markViewed(11, $this->lesson);

        $this->assertEquals(1, LessonView::count());
        $this->assertEquals('2020-01-01 10:00:00', (string) LessonView::first()->first_viewed_at);
    }

    public function testTwoUsersGetTwoRows()
    {
        $tracker = new ProgressTracker;
        $tracker->markViewed(11, $this->lesson);
        $tracker->markViewed(12, $this->lesson);

        $this->assertEquals(2, LessonView::count());
    }

    public function testNoUserRecordsNothing()
    {
        (new ProgressTracker)->markViewed(null, $this->lesson);

        $this->assertEquals(0, LessonView::count());
    }

    public function testSummaryCountsReadableLessonsAndViewedOnes()
    {
        $second = $this->makeLesson('Second lesson');
        $this->makeLesson('Third lesson');
        $this->makeLesson('Archived lesson', null, false);
        LessonView::create(['user_id' => 11, 'node_id' => $this->lesson->id]);
        LessonView::create(['user_id' => 11, 'node_id' => $second->id]);

        $summary = (new ProgressTracker)->summary(11, $this->treeFor(11));

        $this->assertEquals(3, $summary['total']);
        $this->assertEquals(2, $summary['viewed']);
        $this->assertEqualsCanonicalizing([$this->lesson->id, $second->id], $summary['viewedIds']);
    }

    public function testSummaryForAVisitorHasNoViews()
    {
        $this->makeLesson('Second lesson');

        $summary = (new ProgressTracker)->summary(null, $this->treeFor(null));

        $this->assertEquals(2, $summary['total']);
        $this->assertEquals(0, $summary['viewed']);
        $this->assertEquals([], $summary['viewedIds']);
    }

    public function testSummaryLeavesOutLockedLessons()
    {
        $this->makeLesson('Preview lesson', Visibility::LISTED);

        $summary = (new ProgressTracker)->summary(11, $this->treeFor(11));

        $this->assertEquals(1, $summary['total']);
    }

    public function testSummaryIgnoresOtherUsersViews()
    {
        LessonView::create(['user_id' => 99, 'node_id' => $this->lesson->id]);

        $summary = (new ProgressTracker)->summary(11, $this->treeFor(11));

        $this->assertEquals(0, $summary['viewed']);
    }
}
