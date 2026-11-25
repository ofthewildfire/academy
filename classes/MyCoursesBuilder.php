<?php namespace NiaInteractive\Academy\Classes;

use NiaInteractive\Academy\Models\Course;
use NiaInteractive\Academy\Models\Enrollment;
use NiaInteractive\Academy\Models\LessonView;
use NiaInteractive\Academy\Models\Organization;
use NiaInteractive\Academy\Models\OrganizationMember;

class MyCoursesBuilder
{
    protected $viewer;

    public function __construct(?CourseViewer $viewer = null)
    {
        $this->viewer = $viewer ?: new CourseViewer;
    }

    public function forUser($userId)
    {
        if ($userId === null) {
            return [];
        }

        $memberOf = OrganizationMember::where('user_id', $userId)->pluck('organization_id');
        $activeOrgIds = Organization::whereIn('id', $memberOf)->where('is_active', true)->pluck('id');

        $courseIds = Enrollment::where(function ($query) use ($userId, $activeOrgIds) {
            $query->where('user_id', $userId)->orWhereIn('organization_id', $activeOrgIds);
        })
            ->pluck('course_id')
            ->unique();

        $items = [];

        foreach (Course::whereIn('id', $courseIds)->orderBy('title')->get() as $course) {
            $page = $this->viewer->forSlug($course->slug, $userId, false);

            if (!$page) {
                continue;
            }

            $lessonIds = $this->readableLessonIds($page['tree']);
            $viewed = $lessonIds
                ? LessonView::where('user_id', $userId)->whereIn('node_id', $lessonIds)->count()
                : 0;

            $items[] = ['course' => $course, 'total' => count($lessonIds), 'viewed' => $viewed];
        }

        return $items;
    }

    protected function readableLessonIds(array $tree)
    {
        $ids = [];

        foreach ($tree as $entry) {
            $lessons = $entry['type'] === 'section' ? $entry['lessons'] : [$entry];

            foreach ($lessons as $lesson) {
                if ($lesson['level'] === AccessLevel::READ || $lesson['level'] === AccessLevel::EDIT) {
                    $ids[] = $lesson['node']->id;
                }
            }
        }

        return $ids;
    }
}
