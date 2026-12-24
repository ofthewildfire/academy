<?php namespace NiaInteractive\Academy\Classes;

use Illuminate\Support\Facades\DB;
use NiaInteractive\Academy\Classes\NodeType;
use NiaInteractive\Academy\Models\Course;
use NiaInteractive\Academy\Models\Node;
use October\Rain\Exception\ApplicationException;

class FacilitatorCourseManager
{

    public function update($userId, $courseId, array $data): Course
    {
        $course = $this->resolveEditableCourse($userId, $courseId);

        $allowedFields = [
            'title',
            'category_id',
            'brief',
            'description',
            'sort_order',
        ];

        foreach ($allowedFields as $field) {
            if (array_key_exists($field, $data)) {
                $course->$field = $data[$field];
            }
        }

        $course->save();

        return $course;
    }

    protected function resolveEditableCourse($userId, $courseId): Course
    {
        $course = Course::find($courseId);

        if (!$course || $userId === null ||
            (new AccessResolver)->courseLevel($course, $userId, false) !== AccessLevel::EDIT) {
            throw new ApplicationException(
                'You cannot manage this course.'
            );
        }

        return $course;
    }

    public function create($userId, $organizationId, array $data): Course
    {
        $canCreate = $userId !== null && (new AccessResolver)
                ->managedOrganizations($userId)
                ->where('id', $organizationId)
                ->exists();

        if (!$canCreate) {
            throw new ApplicationException(
                'You cannot create courses for this organization.'
            );
        }

        return Course::create([
            'title' => $data['title'] ?? null,
            'category_id' => $data['category_id'] ?? null,
            'brief' => $data['brief'] ?? null,
            'description' => $data['description'] ?? null,
            'organization_id' => $organizationId,
            'author_id' => $userId,
            'visibility' => Visibility::PRIVATE,
            'is_active' => true,
        ]);
    }

    public function archive($userId, $courseId): Course
    {
        $course = $this->resolveEditableCourse($userId, $courseId);

        $course->is_active = false;
        $course->save();

        return $course;
    }

    public function restore($userId, $courseId): Course
    {
        $course = $this->resolveEditableCourse($userId, $courseId);

        $course->is_active = true;
        $course->save();

        return $course;
    }

    public function changeVisibility($userId, $courseId, string $visibility): Course
    {
        $course = $this->resolveEditableCourse($userId, $courseId);

        $course->visibility = $visibility;
        $course->save();

        return $course;
    }

    public function createNode($userId, $courseId, array $data): Node
    {
        $course = $this->resolveEditableCourse($userId, $courseId);

        $parentId = $data['parent_id'] ?? null;

        if ($parentId === '') {
            $parentId = null;
        }

        if ($parentId !== null) {
            if (
                (!is_int($parentId) && !is_string($parentId)) ||
                filter_var($parentId, FILTER_VALIDATE_INT, [
                    'options' => ['min_range' => 1],
                ]) === false
            ) {
                throw new ValidationException([
                    'parent_id' => 'Please select a valid section.',
                ]);
            }

            $parentId = (int) $parentId;
        }

        $query = Node::where('course_id', $course->id);

        if ($parentId === null) {
            $query->whereNull('parent_id');
        } else {
            $query->where('parent_id', $parentId);
        }

        $sortOrder = (int) $query->max('sort_order') + 1;

        return Node::create([
            'course_id' => $course->id,
            'title' => $data['title'] ?? null,
            'type' => $data['type'] ?? null,
            'parent_id' => $parentId,
            'sort_order' => $sortOrder,
            'is_active' => true,
        ]);
    }

    protected function resolveEditableNode($userId, $courseId, $nodeId): Node
    {
        $course = $this->resolveEditableCourse($userId, $courseId);

        $node = Node::where('course_id', $course->id)
            ->where('id', $nodeId)
            ->first();

        if (!$node) {
            throw new ApplicationException('You cannot manage this content.');
        }

        return $node;
    }

    public function updateNode($userId, $courseId, $nodeId, array $data): Node
    {
        $node = $this->resolveEditableNode($userId, $courseId, $nodeId);

        $allowedFields = ['title', 'brief'];

        if ($node->type === NodeType::LESSON) {
            $allowedFields[] = 'content';
        }

        foreach ($allowedFields as $field) {
            if (array_key_exists($field, $data)) {
                $node->$field = $data[$field];
            }
        }

        $node->save();

        return $node;
    }

    public function archiveNode($userId, $courseId, $nodeId): Node
    {
        $node = $this->resolveEditableNode($userId, $courseId, $nodeId);

        $node->is_active = false;
        $node->save();

        return $node;
    }

    public function restoreNode($userId, $courseId, $nodeId): Node
    {
        $node = $this->resolveEditableNode($userId, $courseId, $nodeId);

        $node->is_active = true;
        $node->save();

        return $node;
    }

    public function moveNode($userId, $courseId, $nodeId, $direction): Node
    {
        $node = $this->resolveEditableNode(
            $userId,
            $courseId,
            $nodeId
        );

        if (!in_array($direction, ['up', 'down'], true)) {
            throw new ValidationException([
                'direction' => 'Invalid movement direction.',
            ]);
        }

        return DB::transaction(function () use ($node, $direction) {
            $query = Node::where('course_id', $node->course_id);

            if ($node->parent_id === null) {
                $query->whereNull('parent_id');
            } else {
                $query->where('parent_id', $node->parent_id);
            }

            $siblings = $query
                ->orderBy('sort_order')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $index = $siblings->search(function ($sibling) use ($node) {
                return $sibling->id == $node->id;
            });

            if ($index === false) {
                throw new ApplicationException('Content not found.');
            }

            $target = $direction === 'up'
                ? $index - 1
                : $index + 1;

            if ($target < 0 || $target >= $siblings->count()) {
                return $node;
            }

            $other = $siblings[$target];

            $siblings[$target] = $siblings[$index];
            $siblings[$index] = $other;

            foreach ($siblings as $position => $sibling) {
                $sibling->sort_order = $position + 1;
                $sibling->save();
            }

            return $node->fresh();
        });
    }
}
