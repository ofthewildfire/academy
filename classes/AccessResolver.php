<?php namespace NiaInteractive\Academy\Classes;

use NiaInteractive\Academy\Models\Course;
use NiaInteractive\Academy\Models\Enrollment;
use NiaInteractive\Academy\Models\Node;
use NiaInteractive\Academy\Models\Organization;
use NiaInteractive\Academy\Models\OrganizationMember;

class AccessResolver
{
    public function courseLevel(Course $course, $userId, bool $isAdmin)
    {
        return $this->levelFor($course, $course->visibility, !$course->is_active, $userId, $isAdmin);
    }

    public function lessonLevel(Node $lesson, $userId, bool $isAdmin)
    {
        $course = $lesson->course;
        $section = $lesson->parent;
        $visibility = $lesson->visibility ?? $course->visibility;
        $archived = !$course->is_active || !$lesson->is_active || ($section && !$section->is_active);

        return $this->levelFor($course, $visibility, $archived, $userId, $isAdmin);
    }

    protected function levelFor(Course $course, $visibility, bool $archived, $userId, bool $isAdmin)
    {
        if ($isAdmin) {
            return AccessLevel::EDIT;
        }

        if ($userId !== null && $this->canEdit($course, $userId)) {
            return AccessLevel::EDIT;
        }

        if ($archived) {
            return AccessLevel::HIDDEN;
        }

        if ($userId !== null && $this->isEnrolled($course, $userId)) {
            return AccessLevel::READ;
        }

        return $this->levelFromVisibility($visibility, $userId);
    }

    public function managedOrganizations($userId)
    {
        return Organization::where('is_active', true)
            ->whereIn('id', OrganizationMember::where('user_id', $userId)
                ->where('role', MemberRole::ADMIN)
                ->select('organization_id'));
    }

    protected function canEdit(Course $course, $userId)
    {
        if (!$course->organization_id) {
            return false;
        }

        return $this->managedOrganizations($userId)
            ->where('id', $course->organization_id)
            ->exists();
    }

    protected function isEnrolled(Course $course, $userId)
    {
        $memberOf = OrganizationMember::where('user_id', $userId)->pluck('organization_id');
        $activeOrgIds = Organization::whereIn('id', $memberOf)->where('is_active', true)->pluck('id');

        return Enrollment::where('course_id', $course->id)
            ->where(function ($query) use ($userId, $activeOrgIds) {
                $query->where('user_id', $userId)
                    ->orWhereIn('organization_id', $activeOrgIds);
            })
            ->exists();
    }

//    protected function levelFromVisibility($visibility)
//    {
//        return match ($visibility) {
//            Visibility::PUBLIC => AccessLevel::READ,
//            Visibility::LISTED => AccessLevel::CARD,
//            default => AccessLevel::HIDDEN,
//        };
//    }

    protected function levelFromVisibility($visibility, $userId)
    {
        return match ($visibility) {
            Visibility::PUBLIC => AccessLevel::READ,
            Visibility::LISTED => AccessLevel::CARD,
            Visibility::SIGNEDIN => $userId !== null ? AccessLevel::CARD : AccessLevel::HIDDEN,
            default => AccessLevel::HIDDEN,
        };
    }
}
