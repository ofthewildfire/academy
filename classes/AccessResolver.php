<?php

namespace NiaInteractive\Academy\Classes;

use NiaInteractive\Academy\Models\Course;
use NiaInteractive\Academy\Models\Enrollment;
use NiaInteractive\Academy\Models\Organization;
use NiaInteractive\Academy\Models\OrganizationMember;

class AccessResolver
{
    public function courseLevel(Course $course, $userId, bool $isAdmin)
    {
        // Rule 1: platform admins can do everything.
        if ($isAdmin) {
            return AccessLevel::EDIT;
        }

        // Rules 2 and 3 only make sense for a signed-in user.
        if ($userId !== null) {
            if ($this->canEdit($course, $userId)) {
                return AccessLevel::EDIT;
            }

            if ($this->isEnrolled($course, $userId)) {
                return AccessLevel::READ;
            }
        }

        // Rule 4: everyone else gets whatever the course's visibility allows.
        return $this->levelFromVisibility($course->visibility);
    }

    protected function canEdit(Course $course, $userId)
    {
        // An Academy-wide course has no owner, so only platform admins can edit it.
        if (!$course->organization_id) {
            return false;
        }

        // The owning organization must still be active.
        $ownerIsActive = Organization::where('id', $course->organization_id)
            ->where('is_active', true)
            ->exists();

        if (!$ownerIsActive) {
            return false;
        }

        return OrganizationMember::where('organization_id', $course->organization_id)
            ->where('user_id', $userId)
            ->where('role', MemberRole::ADMIN)
            ->exists();
    }

    protected function isEnrolled(Course $course, $userId)
    {
        // The organizations this user belongs to, keeping only the active ones.
        $memberOf = OrganizationMember::where('user_id', $userId)->pluck('organization_id');
        $activeOrgIds = Organization::whereIn('id', $memberOf)->where('is_active', true)->pluck('id');

        // Enrolled directly, or through one of those organizations.
        // The or-condition sits inside a group so it cannot escape the course filter.
        return Enrollment::where('course_id', $course->id)
            ->where(function ($query) use ($userId, $activeOrgIds) {
                $query->where('user_id', $userId)
                    ->orWhereIn('organization_id', $activeOrgIds);
            })
            ->exists();
    }

    protected function levelFromVisibility($visibility)
    {
        return match ($visibility) {
            Visibility::PUBLIC => AccessLevel::READ,
            Visibility::LISTED => AccessLevel::CARD,
            default => AccessLevel::HIDDEN,
        };
    }
}




//namespace NiaInteractive\Academy\Classes;
//
//use NiaInteractive\Academy\Models\Course;
//
//class AccessResolver
//{
//    public function courseLevel(Course $course, $userId, bool $isAdmin)
//    {
//        return AccessLevel::HIDDEN;
//    }
//}
