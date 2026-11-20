<?php namespace NiaInteractive\Academy\Tests;

use NiaInteractive\Academy\Classes\AccessLevel;
use NiaInteractive\Academy\Classes\AccessResolver;
use NiaInteractive\Academy\Classes\MemberRole;
use NiaInteractive\Academy\Classes\Visibility;
use NiaInteractive\Academy\Models\Category;
use NiaInteractive\Academy\Models\Course;
use NiaInteractive\Academy\Models\Enrollment;
use NiaInteractive\Academy\Models\Organization;
use NiaInteractive\Academy\Models\OrganizationMember;

require_once __DIR__ . '/AcademyTest.php';

class AccessResolverTest extends AcademyTest
{
    protected $category;
    protected $orgA;   // owns the course
    protected $orgB;   // enrolled in the course

    public function setUp(): void
    {
        parent::setUp();

        $this->category = Category::create(['name' => 'Access']);
        $this->orgA = Organization::create(['name' => 'Org A']);
        $this->orgB = Organization::create(['name' => 'Org B']);
    }

    protected function makeCourse($visibility)
    {
        return Course::create([
            'category_id' => $this->category->id,
            'organization_id' => $this->orgA->id,
            'title' => 'Access course',
            'visibility' => $visibility,
        ]);
    }

    // returns [user id, is platform admin].
    protected function viewer($name, $course)
    {
        switch ($name) {
            case 'anonymous':
                return [null, false];

            case 'signed-in':
                return [10, false];

            case 'enrolled-directly':
                Enrollment::create(['course_id' => $course->id, 'user_id' => 11]);
                return [11, false];

            case 'enrolled-via-org':
                OrganizationMember::create(['organization_id' => $this->orgB->id, 'user_id' => 12, 'role' => MemberRole::MEMBER]);
                Enrollment::create(['course_id' => $course->id, 'organization_id' => $this->orgB->id]);
                return [12, false];

            case 'org-admin':
                OrganizationMember::create(['organization_id' => $this->orgA->id, 'user_id' => 13, 'role' => MemberRole::ADMIN]);
                return [13, false];

            case 'platform-admin':
                return [14, true];
        }
    }

    /**
     * @dataProvider cells
     */
    public function testCourseAccess($viewerName, $visibility, $expected)
    {
        $course = $this->makeCourse($visibility);
        [$userId, $isAdmin] = $this->viewer($viewerName, $course);

        $level = (new AccessResolver)->courseLevel($course, $userId, $isAdmin);

        $this->assertEquals($expected, $level);
    }

    public static function cells()
    {
        return [
            'anonymous, public'    => ['anonymous', Visibility::PUBLIC, AccessLevel::READ],
            'anonymous, listed'    => ['anonymous', Visibility::LISTED, AccessLevel::CARD],
            'anonymous, private'   => ['anonymous', Visibility::PRIVATE, AccessLevel::HIDDEN],

            'signed-in, public'    => ['signed-in', Visibility::PUBLIC, AccessLevel::READ],
            'signed-in, listed'    => ['signed-in', Visibility::LISTED, AccessLevel::CARD],
            'signed-in, private'   => ['signed-in', Visibility::PRIVATE, AccessLevel::HIDDEN],

            'enrolled directly, public'  => ['enrolled-directly', Visibility::PUBLIC, AccessLevel::READ],
            'enrolled directly, listed'  => ['enrolled-directly', Visibility::LISTED, AccessLevel::READ],
            'enrolled directly, private' => ['enrolled-directly', Visibility::PRIVATE, AccessLevel::READ],

            'enrolled via org, public'  => ['enrolled-via-org', Visibility::PUBLIC, AccessLevel::READ],
            'enrolled via org, listed'  => ['enrolled-via-org', Visibility::LISTED, AccessLevel::READ],
            'enrolled via org, private' => ['enrolled-via-org', Visibility::PRIVATE, AccessLevel::READ],

            'org admin, public'    => ['org-admin', Visibility::PUBLIC, AccessLevel::EDIT],
            'org admin, listed'    => ['org-admin', Visibility::LISTED, AccessLevel::EDIT],
            'org admin, private'   => ['org-admin', Visibility::PRIVATE, AccessLevel::EDIT],

            'platform admin, public'  => ['platform-admin', Visibility::PUBLIC, AccessLevel::EDIT],
            'platform admin, listed'  => ['platform-admin', Visibility::LISTED, AccessLevel::EDIT],
            'platform admin, private' => ['platform-admin', Visibility::PRIVATE, AccessLevel::EDIT],
        ];
    }
}
