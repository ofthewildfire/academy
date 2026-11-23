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
