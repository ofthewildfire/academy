<?php namespace NiaInteractive\Academy\Tests;

use NiaInteractive\Academy\Classes\AccessLevel;
use NiaInteractive\Academy\Classes\CourseViewer;
use NiaInteractive\Academy\Classes\NodeType;
use NiaInteractive\Academy\Classes\Visibility;
use NiaInteractive\Academy\Models\Category;
use NiaInteractive\Academy\Models\Course;
use NiaInteractive\Academy\Models\Enrollment;
use NiaInteractive\Academy\Models\Node;

require_once __DIR__ . '/AcademyTest.php';

class CourseViewerTest extends AcademyTest
{
    protected $category;

    public function setUp(): void
    {
        parent::setUp();

        $this->category = Category::create(['name' => 'Viewer']);
    }

    protected function makeCourse($visibility, $title = 'Viewer course')
    {
        return Course::create([
            'category_id' => $this->category->id,
            'title' => $title,
            'visibility' => $visibility,
        ])->fresh();
    }

    protected function makeSection($course, $title, $order, $active = true)
    {
        return Node::create([
            'course_id' => $course->id,
            'type' => NodeType::SECTION,
            'title' => $title,
            'sort_order' => $order,
            'is_active' => $active,
        ]);
    }

    protected function makeLesson($course, $title, $order, $section = null, $visibility = null, $active = true, $content = null)
    {
        $data = [
            'type' => NodeType::LESSON,
            'title' => $title,
            'sort_order' => $order,
            'visibility' => $visibility,
            'is_active' => $active,
            'content' => $content,
        ];

        if ($section) {
            $data['parent_id'] = $section->id;
        }
        else {
            $data['course_id'] = $course->id;
        }

        return Node::create($data);
    }

    protected function outline(array $tree)
    {
        $lines = [];

        foreach ($tree as $entry) {
            if ($entry['type'] === 'section') {
                $lines[] = 'Section: ' . $entry['node']->title;

                foreach ($entry['lessons'] as $lesson) {
                    $lines[] = '  ' . $lesson['node']->title . ' [' . $lesson['level'] . ']';
                }
            }
            else {
                $lines[] = $entry['node']->title . ' [' . $entry['level'] . ']';
            }
        }

        return $lines;
    }

    public function testUnknownSlugGivesNull()
    {
        $this->assertNull((new CourseViewer)->forSlug('nothing-here', null, false));
    }

    public function testPrivateCourseIsHiddenFromAVisitor()
    {
        $course = $this->makeCourse(Visibility::PRIVATE);

        $this->assertNull((new CourseViewer)->forSlug($course->slug, null, false));
    }

    public function testPublicCourseGivesTheCourseAndAReadLevel()
    {
        $course = $this->makeCourse(Visibility::PUBLIC);

        $page = (new CourseViewer)->forSlug($course->slug, null, false);

        $this->assertEquals($course->id, $page['course']->id);
        $this->assertEquals(AccessLevel::READ, $page['level']);
    }

    public function testListedCourseGivesACardLevelToAVisitor()
    {
        $course = $this->makeCourse(Visibility::LISTED);

        $page = (new CourseViewer)->forSlug($course->slug, null, false);

        $this->assertEquals(AccessLevel::CARD, $page['level']);
    }

    public function testOutlineListsSectionsWithTheirLessonsInOrder()
    {
        $course = $this->makeCourse(Visibility::PUBLIC);
        $second = $this->makeSection($course, 'Week 2', 2);
        $first = $this->makeSection($course, 'Week 1', 1);
        $this->makeLesson($course, 'B', 2, $first);
        $this->makeLesson($course, 'A', 1, $first);
        $this->makeLesson($course, 'C', 1, $second);

        $page = (new CourseViewer)->forSlug($course->slug, null, false);

        $this->assertEquals([
            'Section: Week 1',
            '  A [read]',
            '  B [read]',
            'Section: Week 2',
            '  C [read]',
        ], $this->outline($page['tree']));
    }

    public function testTopLevelLessonsAndSectionsShareOneOrder()
    {
        $course = $this->makeCourse(Visibility::PUBLIC);
        $section = $this->makeSection($course, 'Week 1', 2);
        $this->makeLesson($course, 'Welcome', 1);
        $this->makeLesson($course, 'Wrap up', 3);
        $this->makeLesson($course, 'A', 1, $section);

        $page = (new CourseViewer)->forSlug($course->slug, null, false);

        $this->assertEquals([
            'Welcome [read]',
            'Section: Week 1',
            '  A [read]',
            'Wrap up [read]',
        ], $this->outline($page['tree']));
    }

    public function testArchivedLessonsAndSectionsAreLeftOut()
    {
        $course = $this->makeCourse(Visibility::PUBLIC);
        $live = $this->makeSection($course, 'Live week', 1);
        $dead = $this->makeSection($course, 'Archived week', 2, false);
        $this->makeLesson($course, 'Kept', 1, $live);
        $this->makeLesson($course, 'Archived lesson', 2, $live, null, false);
        $this->makeLesson($course, 'In archived week', 1, $dead);

        $page = (new CourseViewer)->forSlug($course->slug, null, false);

        $this->assertEquals(['Section: Live week', '  Kept [read]'], $this->outline($page['tree']));
    }

    public function testEmptySectionsAreLeftOut()
    {
        $course = $this->makeCourse(Visibility::PUBLIC);
        $this->makeSection($course, 'Empty week', 1);
        $live = $this->makeSection($course, 'Live week', 2);
        $this->makeLesson($course, 'A', 1, $live);

        $page = (new CourseViewer)->forSlug($course->slug, null, false);

        $this->assertEquals(['Section: Live week', '  A [read]'], $this->outline($page['tree']));
    }

    public function testPrivateLessonIsLeftOutForAVisitorButShownToAnEnrolledUser()
    {
        $course = $this->makeCourse(Visibility::PUBLIC);
        $section = $this->makeSection($course, 'Week 1', 1);
        $this->makeLesson($course, 'Open', 1, $section);
        $this->makeLesson($course, 'Members only', 2, $section, Visibility::PRIVATE);
        Enrollment::create(['course_id' => $course->id, 'user_id' => 11]);

        $visitor = (new CourseViewer)->forSlug($course->slug, null, false);
        $enrolled = (new CourseViewer)->forSlug($course->slug, 11, false);

        $this->assertEquals(['Section: Week 1', '  Open [read]'], $this->outline($visitor['tree']));
        $this->assertEquals(
            ['Section: Week 1', '  Open [read]', '  Members only [read]'],
            $this->outline($enrolled['tree'])
        );
    }

    public function testListedLessonShowsAsLockedToAVisitor()
    {
        $course = $this->makeCourse(Visibility::PUBLIC);
        $section = $this->makeSection($course, 'Week 1', 1);
        $this->makeLesson($course, 'Preview', 1, $section, Visibility::LISTED);

        $page = (new CourseViewer)->forSlug($course->slug, null, false);

        $this->assertEquals(['Section: Week 1', '  Preview [card]'], $this->outline($page['tree']));
    }

    public function testLessonGivesTheLessonAndItsCourse()
    {
        $course = $this->makeCourse(Visibility::PUBLIC);
        $section = $this->makeSection($course, 'Week 1', 1);
        $lesson = $this->makeLesson($course, 'Intro', 1, $section);

        $page = (new CourseViewer)->lesson($course->slug, $lesson->slug, null, false);

        $this->assertEquals($course->id, $page['course']->id);
        $this->assertEquals($lesson->id, $page['lesson']->id);
        $this->assertEquals(AccessLevel::READ, $page['level']);
    }

    public function testUnknownCourseSlugGivesNullForALesson()
    {
        $course = $this->makeCourse(Visibility::PUBLIC);
        $lesson = $this->makeLesson($course, 'Intro', 1);

        $this->assertNull((new CourseViewer)->lesson('nothing-here', $lesson->slug, null, false));
    }

    public function testUnknownLessonSlugGivesNull()
    {
        $course = $this->makeCourse(Visibility::PUBLIC);

        $this->assertNull((new CourseViewer)->lesson($course->slug, 'nothing-here', null, false));
    }

    public function testLessonFromAnotherCourseGivesNull()
    {
        $one = $this->makeCourse(Visibility::PUBLIC, 'Course one');
        $two = $this->makeCourse(Visibility::PUBLIC, 'Course two');
        $lesson = $this->makeLesson($two, 'Elsewhere', 1);

        $this->assertNull((new CourseViewer)->lesson($one->slug, $lesson->slug, null, false));
    }

    public function testASectionIsNotALessonPage()
    {
        $course = $this->makeCourse(Visibility::PUBLIC);
        $section = $this->makeSection($course, 'Week 1', 1);
        $this->makeLesson($course, 'A', 1, $section);

        $this->assertNull((new CourseViewer)->lesson($course->slug, $section->slug, null, false));
    }

    public function testPrivateLessonIsHiddenFromAVisitorButOpenToAnEnrolledUser()
    {
        $course = $this->makeCourse(Visibility::PUBLIC);
        $lesson = $this->makeLesson($course, 'Members only', 1, null, Visibility::PRIVATE);
        Enrollment::create(['course_id' => $course->id, 'user_id' => 11]);

        $this->assertNull((new CourseViewer)->lesson($course->slug, $lesson->slug, null, false));

        $page = (new CourseViewer)->lesson($course->slug, $lesson->slug, 11, false);

        $this->assertEquals(AccessLevel::READ, $page['level']);
    }

    public function testArchivedLessonGivesNull()
    {
        $course = $this->makeCourse(Visibility::PUBLIC);
        $lesson = $this->makeLesson($course, 'Old', 1, null, null, false);

        $this->assertNull((new CourseViewer)->lesson($course->slug, $lesson->slug, null, false));
    }

    public function testLockedLessonHasNoBody()
    {
        $course = $this->makeCourse(Visibility::PUBLIC);
        $lesson = $this->makeLesson($course, 'Preview', 1, null, Visibility::LISTED, true, '<p>Secret body</p>');

        $page = (new CourseViewer)->lesson($course->slug, $lesson->slug, null, false);

        $this->assertEquals(AccessLevel::CARD, $page['level']);
        $this->assertNull($page['lesson']->content);
    }

    public function testPublicLessonInAPrivateCourseCanBeRead()
    {
        $course = $this->makeCourse(Visibility::PRIVATE);
        $lesson = $this->makeLesson($course, 'Open', 1, null, Visibility::PUBLIC);

        $page = (new CourseViewer)->lesson($course->slug, $lesson->slug, null, false);

        $this->assertEquals(AccessLevel::READ, $page['level']);
    }

    public function testPreviousAndNextFollowTheOutlineAndSkipHiddenLessons()
    {
        $course = $this->makeCourse(Visibility::PUBLIC);
        $first = $this->makeSection($course, 'Week 1', 1);
        $second = $this->makeSection($course, 'Week 2', 2);
        $a = $this->makeLesson($course, 'A', 1, $first);
        $this->makeLesson($course, 'B', 2, $first, Visibility::PRIVATE);
        $c = $this->makeLesson($course, 'C', 1, $second);
        Enrollment::create(['course_id' => $course->id, 'user_id' => 11]);

        $atA = (new CourseViewer)->lesson($course->slug, $a->slug, null, false);
        $atC = (new CourseViewer)->lesson($course->slug, $c->slug, null, false);
        $enrolledAtA = (new CourseViewer)->lesson($course->slug, $a->slug, 11, false);

        $this->assertNull($atA['previous']);
        $this->assertEquals('C', $atA['next']->title);
        $this->assertEquals('A', $atC['previous']->title);
        $this->assertNull($atC['next']);
        $this->assertEquals('B', $enrolledAtA['next']->title);
    }
}
