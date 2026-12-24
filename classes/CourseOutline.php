<?php

namespace NiaInteractive\Academy\Classes;
use NiaInteractive\Academy\Models\Course;
use NiaInteractive\Academy\Models\Node;


class CourseOutline
{
    protected $course;
    protected $flat;

    public function __construct(Course $course)
    {
        $this->course = $course;
    }

    public function lessons()
    {
        if ($this->flat !== null) {
            return $this->flat;
        }

        // one query for the whole course
        $nodes = Node::where('course_id', $this->course->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $childrenOf = $nodes->whereNotNull('parent_id')->groupBy('parent_id');
        $list = collect();

        foreach ($nodes->whereNull('parent_id') as $node) {
            if (!$node->is_active) {
                continue;
            }

            if ($node->type === NodeType::LESSON) {
                $list->push($node);
            }
            elseif ($node->type === NodeType::SECTION) {
                foreach ($childrenOf->get($node->id, collect()) as $child) {
                    if ($child->is_active && $child->type === NodeType::LESSON) {
                        $list->push($child);
                    }
                }
            }
        }

        return $this->flat = $list->values();
    }

    public function count()
    {
        return $this->lessons()->count();
    }

    public function next(Node $lesson)
    {
        return $this->neighbour($lesson, 1);
    }

    public function previous(Node $lesson)
    {
        return $this->neighbour($lesson, -1);
    }

    protected function neighbour(Node $lesson, $step)
    {
        $lessons = $this->lessons();

        $position = $lessons->search(function ($item) use ($lesson) {
            return (int) $item->id === (int) $lesson->id;
        });

        if ($position === false) {
            return null;
        }

        return $lessons->get($position + $step);
    }

    public function curriculum()
    {
        $nodes = Node::where('course_id', $this->course->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $childrenOf = $nodes->whereNotNull('parent_id')
            ->groupBy('parent_id');

        return $nodes->whereNull('parent_id')
            ->map(function ($node) use ($childrenOf) {
                return [
                    'node' => $node,
                    'children' => $childrenOf->get($node->id, collect()),
                ];
            })->values();
    }
}
