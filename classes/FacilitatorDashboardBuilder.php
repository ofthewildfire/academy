<?php namespace NiaInteractive\Academy\Classes;

class FacilitatorDashboardBuilder
{
    public function forUser($userId)
    {
        if ($userId === null) {
            return [];
        }

        $organizations = (new AccessResolver)
            ->managedOrganizations($userId)
            ->with('courses.category')
            ->orderBy('name')
            ->get();

        $items = [];

        foreach ($organizations as $organization) {
            $items[] = [
                'organization' => $organization,
                'courses' => $organization->courses,
            ];
        }

        return $items;
    }
}
