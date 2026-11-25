<?php namespace NiaInteractive\Academy\Tests;

use NiaInteractive\Academy\Classes\NodeType;
use NiaInteractive\Academy\Classes\ProgressTracker;
use NiaInteractive\Academy\Models\Category;
use NiaInteractive\Academy\Models\Course;
use NiaInteractive\Academy\Models\LessonView;
use NiaInteractive\Academy\Models\Node;

require_once __DIR__ . '/AcademyTest.php';

class ProgressTrackerTest extends AcademyTest
{
    protected $lesson;

    public function setUp(): void
    {
        parent::setUp();

        $category = Category::create(['name' => 'Progress']);
        $course = Course::create(['category_id' => $category->id, 'title' => 'Progress course']);
        $this->lesson = Node::create([
            'course_id' => $course->id,
            'type' => NodeType::LESSON,
            'title' => 'First lesson',
        ]);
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
}
