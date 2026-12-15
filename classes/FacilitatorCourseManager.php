<?php namespace NiaInteractive\Academy\Classes;

use NiaInteractive\Academy\Models\Course;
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

}
