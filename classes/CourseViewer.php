<?php namespace NiaInteractive\Academy\Classes;

use NiaInteractive\Academy\Models\Course;
use NiaInteractive\Academy\Models\Node;

class CourseViewer
{
    protected $resolver;

    public function __construct(?AccessResolver $resolver = null)
    {
        $this->resolver = $resolver ?: new AccessResolver;
    }

    public function forSlug(string $slug, $userId, bool $isAdmin)
    {
        $course = Course::where('slug', $slug)->first();

        if (!$course) {
            return null;
        }

        $level = $this->resolver->courseLevel($course, $userId, $isAdmin);

        if ($level === AccessLevel::HIDDEN) {
            return null;
        }

        return [
            'course' => $course,
            'level' => $level,
            'tree' => $this->tree($course, $userId, $isAdmin),
        ];
    }

    public function lesson(string $courseSlug, string $lessonSlug, $userId, bool $isAdmin)
    {
        $course = Course::where('slug', $courseSlug)->first();

        if (!$course) {
            return null;
        }

        $lesson = Node::where('course_id', $course->id)
            ->where('slug', $lessonSlug)
            ->where('type', NodeType::LESSON)
            ->first();

        if (!$lesson) {
            return null;
        }

        $level = $this->resolver->lessonLevel($lesson, $userId, $isAdmin);

        if ($level === AccessLevel::HIDDEN) {
            return null;
        }

        $tree = $this->tree($course, $userId, $isAdmin);
        [$previous, $next] = $this->neighbours($tree, $lesson->id);

        if ($level === AccessLevel::CARD) {
            $lesson->content = null;
        }

        return [
            'course' => $course,
            'lesson' => $lesson,
            'level' => $level,
            'tree' => $tree,
            'previous' => $previous,
            'next' => $next,
        ];
    }

    protected function neighbours(array $tree, $lessonId)
    {
        $nodes = [];

        foreach ($tree as $entry) {
            if ($entry['type'] === 'section') {
                foreach ($entry['lessons'] as $lesson) {
                    $nodes[] = $lesson['node'];
                }
            }
            else {
                $nodes[] = $entry['node'];
            }
        }

        foreach ($nodes as $index => $node) {
            if ((int) $node->id === (int) $lessonId) {
                return [$nodes[$index - 1] ?? null, $nodes[$index + 1] ?? null];
            }
        }

        return [null, null];
    }

    protected function tree(Course $course, $userId, bool $isAdmin)
    {
        $nodes = Node::where('course_id', $course->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $lessonsBySection = $nodes->where('type', NodeType::LESSON)->whereNotNull('parent_id')->groupBy('parent_id');
        $tree = [];

        foreach ($nodes->whereNull('parent_id') as $node) {
            if ($node->type === NodeType::LESSON) {
                $level = $this->resolver->lessonLevel($node, $userId, $isAdmin);

                if ($level !== AccessLevel::HIDDEN) {
                    $tree[] = ['type' => 'lesson', 'node' => $node, 'level' => $level];
                }

                continue;
            }

            $lessons = [];

            foreach ($lessonsBySection->get($node->id, []) as $lesson) {
                $level = $this->resolver->lessonLevel($lesson, $userId, $isAdmin);

                if ($level !== AccessLevel::HIDDEN) {
                    $lessons[] = ['node' => $lesson, 'level' => $level];
                }
            }

            if ($lessons) {
                $tree[] = ['type' => 'section', 'node' => $node, 'lessons' => $lessons];
            }
        }

        return $tree;
    }
}
