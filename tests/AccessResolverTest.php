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
use NiaInteractive\Academy\Classes\NodeType;
use NiaInteractive\Academy\Models\Node;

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
        ])->fresh();
    }

    // returns [user id, is platform admin].
    protected function viewer($name, $course)
    {
        if ($name === 'anonymous') {
            return [null, false];
        }

        $user = $this->createUser($name);

        switch ($name) {
            case 'signed-in':
                return [$user->id, false];

            case 'enrolled-directly':
                Enrollment::create([
                    'course_id' => $course->id,
                    'user_id' => $user->id,
                ]);
                return [$user->id, false];

            case 'enrolled-via-org':
                OrganizationMember::create([
                    'organization_id' => $this->orgB->id,
                    'user_id' => $user->id,
                    'role' => MemberRole::MEMBER,
                ]);
                Enrollment::create([
                    'course_id' => $course->id,
                    'organization_id' => $this->orgB->id,
                ]);
                return [$user->id, false];

            case 'org-admin':
                OrganizationMember::create([
                    'organization_id' => $this->orgA->id,
                    'user_id' => $user->id,
                    'role' => MemberRole::ADMIN,
                ]);
                return [$user->id, false];

            case 'platform-admin':
                return [$user->id, true];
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

            'anonymous, signedin'         => ['anonymous', Visibility::SIGNEDIN, AccessLevel::HIDDEN],
            'signed-in, signedin'         => ['signed-in', Visibility::SIGNEDIN, AccessLevel::CARD],
            'enrolled directly, signedin' => ['enrolled-directly', Visibility::SIGNEDIN, AccessLevel::READ],
            'enrolled via org, signedin'  => ['enrolled-via-org', Visibility::SIGNEDIN, AccessLevel::READ],
            'org admin, signedin'         => ['org-admin', Visibility::SIGNEDIN, AccessLevel::EDIT],
            'platform admin, signedin'    => ['platform-admin', Visibility::SIGNEDIN, AccessLevel::EDIT],
        ];
    }

    protected function makeLesson($courseVisibility, $lessonVisibility)
    {
        $course = $this->makeCourse($courseVisibility);

        $lesson = Node::create([
            'course_id' => $course->id,
            'type' => NodeType::LESSON,
            'title' => 'Access lesson',
            'visibility' => $lessonVisibility,
        ]);

        return [$course, $lesson->fresh()];
    }

    /**
     * @dataProvider lessonCells
     */
    public function testLessonAccess($viewerName, $courseVisibility, $lessonVisibility, $expected)
    {
        [$course, $lesson] = $this->makeLesson($courseVisibility, $lessonVisibility);
        [$userId, $isAdmin] = $this->viewer($viewerName, $course);

        $level = (new AccessResolver)->lessonLevel($lesson, $userId, $isAdmin);

        $this->assertEquals($expected, $level);
    }

    public static function lessonCells()
    {
        return [
            'no own visibility, public course'  => ['anonymous', Visibility::PUBLIC, null, AccessLevel::READ],
            'no own visibility, listed course'  => ['anonymous', Visibility::LISTED, null, AccessLevel::CARD],
            'no own visibility, private course' => ['anonymous', Visibility::PRIVATE, null, AccessLevel::HIDDEN],
            'public lesson in a listed course'  => ['anonymous', Visibility::LISTED, Visibility::PUBLIC, AccessLevel::READ],
            'public lesson in a private course' => ['anonymous', Visibility::PRIVATE, Visibility::PUBLIC, AccessLevel::READ],
            'private lesson in a public course' => ['anonymous', Visibility::PUBLIC, Visibility::PRIVATE, AccessLevel::HIDDEN],
            'listed lesson in a public course'  => ['anonymous', Visibility::PUBLIC, Visibility::LISTED, AccessLevel::CARD],
            'enrolled reads a private lesson'   => ['enrolled-directly', Visibility::PUBLIC, Visibility::PRIVATE, AccessLevel::READ],
            'org admin edits any lesson'        => ['org-admin', Visibility::PRIVATE, Visibility::PRIVATE, AccessLevel::EDIT],
            'platform admin edits any lesson'   => ['platform-admin', Visibility::PRIVATE, Visibility::PRIVATE, AccessLevel::EDIT],

            'signedin lesson in a public course, anonymous' => ['anonymous', Visibility::PUBLIC, Visibility::SIGNEDIN, AccessLevel::HIDDEN],
            'signedin lesson in a public course, signed in' => ['signed-in', Visibility::PUBLIC, Visibility::SIGNEDIN, AccessLevel::CARD],
            'no own visibility, signedin course, anonymous' => ['anonymous', Visibility::SIGNEDIN, null, AccessLevel::HIDDEN],
            'no own visibility, signedin course, signed in' => ['signed-in', Visibility::SIGNEDIN, null, AccessLevel::CARD],
            'public lesson in a signedin course'            => ['anonymous', Visibility::SIGNEDIN, Visibility::PUBLIC, AccessLevel::READ],
            'enrolled reads a signedin lesson'              => ['enrolled-directly', Visibility::PUBLIC, Visibility::SIGNEDIN, AccessLevel::READ],
        ];
    }

    /**
     * @dataProvider archivedCells
     */
    public function testArchivedCourse($viewerName, $expected)
    {
        $course = $this->makeCourse(Visibility::PUBLIC);
        $course->is_active = false;
        $course->save();
        [$userId, $isAdmin] = $this->viewer($viewerName, $course);

        $level = (new AccessResolver)->courseLevel($course, $userId, $isAdmin);

        $this->assertEquals($expected, $level);
    }

    public static function archivedCells()
    {
        return [
            'anonymous'         => ['anonymous', AccessLevel::HIDDEN],
            'signed-in'         => ['signed-in', AccessLevel::HIDDEN],
            'enrolled directly' => ['enrolled-directly', AccessLevel::HIDDEN],
            'enrolled via org'  => ['enrolled-via-org', AccessLevel::HIDDEN],
            'org admin'         => ['org-admin', AccessLevel::EDIT],
            'platform admin'    => ['platform-admin', AccessLevel::EDIT],
        ];
    }

    public function testArchivedLessonIsHiddenFromAnEnrolledStudent()
    {
        [$course, $lesson] = $this->makeLesson(Visibility::PUBLIC, null);
        $lesson->is_active = false;
        $lesson->save();
        [$userId, $isAdmin] = $this->viewer('enrolled-directly', $course);

        $level = (new AccessResolver)->lessonLevel($lesson, $userId, $isAdmin);

        $this->assertEquals(AccessLevel::HIDDEN, $level);
    }

    public function testArchivedLessonCanStillBeEditedByTheOrgAdmin()
    {
        [$course, $lesson] = $this->makeLesson(Visibility::PUBLIC, null);
        $lesson->is_active = false;
        $lesson->save();
        [$userId, $isAdmin] = $this->viewer('org-admin', $course);

        $level = (new AccessResolver)->lessonLevel($lesson, $userId, $isAdmin);

        $this->assertEquals(AccessLevel::EDIT, $level);
    }

    public function testLessonInAnArchivedCourseIsHidden()
    {
        [$course, $lesson] = $this->makeLesson(Visibility::PUBLIC, null);
        $course->is_active = false;
        $course->save();
        [$userId, $isAdmin] = $this->viewer('enrolled-directly', $course);

        $level = (new AccessResolver)->lessonLevel($lesson, $userId, $isAdmin);

        $this->assertEquals(AccessLevel::HIDDEN, $level);
    }

    public function testRetiredOwnerGrantsNoEditRights()
    {
        $course = $this->makeCourse(Visibility::PRIVATE);
        [$userId, $isAdmin] = $this->viewer('org-admin', $course);
        $this->orgA->is_active = false;
        $this->orgA->save();

        $level = (new AccessResolver)->courseLevel($course, $userId, $isAdmin);

        $this->assertEquals(AccessLevel::HIDDEN, $level);
    }

    public function testRetiredOrganizationGrantsNoCascadeAccess()
    {
        $course = $this->makeCourse(Visibility::PRIVATE);
        [$userId, $isAdmin] = $this->viewer('enrolled-via-org', $course);
        $this->orgB->is_active = false;
        $this->orgB->save();

        $level = (new AccessResolver)->courseLevel($course, $userId, $isAdmin);

        $this->assertEquals(AccessLevel::HIDDEN, $level);
    }

    public function testAnonymousVisitorDoesNotInheritAnOrganizationEnrollment()
    {
        $course = $this->makeCourse(Visibility::PRIVATE);
        Enrollment::create(['course_id' => $course->id, 'organization_id' => $this->orgB->id]);

        $level = (new AccessResolver)->courseLevel($course, null, false);

        $this->assertEquals(AccessLevel::HIDDEN, $level);
    }

    public function testEnrolledBothWaysStillJustReads()
    {
        $user = $this->createUser();
        $course = $this->makeCourse(Visibility::PRIVATE);

        OrganizationMember::create([
            'organization_id' => $this->orgB->id,
            'user_id' => $user->id,
            'role' => MemberRole::MEMBER,
        ]);

        Enrollment::create([
            'course_id' => $course->id,
            'organization_id' => $this->orgB->id,
        ]);

        Enrollment::create([
            'course_id' => $course->id,
            'user_id' => $user->id,
        ]);

        $level = (new AccessResolver)->courseLevel($course, $user->id, false);

        $this->assertEquals(AccessLevel::READ, $level);
    }

    public function testLessonInAnArchivedSectionIsHidden()
    {
        $course = $this->makeCourse(Visibility::PUBLIC);
        $section = Node::create([
            'course_id' => $course->id,
            'type' => NodeType::SECTION,
            'title' => 'Dead week',
            'is_active' => false,
        ]);
        $lesson = Node::create(['parent_id' => $section->id, 'type' => NodeType::LESSON, 'title' => 'Inside']);
        [$userId, $isAdmin] = $this->viewer('enrolled-directly', $course);

        $level = (new AccessResolver)->lessonLevel($lesson->fresh(), $userId, $isAdmin);

        $this->assertEquals(AccessLevel::HIDDEN, $level);
    }

    public function testOnlyAdministeredOrganizationsAreManageable()
    {
        $user = $this->createUser('facilitator');

        $managed = Organization::create(['name' => 'Managed']);
        $unmanaged = Organization::create(['name' => 'Unmanaged']);

        OrganizationMember::create([
            'organization_id' => $managed->id,
            'user_id' => $user->id,
            'role' => MemberRole::ADMIN,
        ]);

        OrganizationMember::create([
            'organization_id' => $unmanaged->id,
            'user_id' => $user->id,
            'role' => MemberRole::MEMBER,
        ]);

        $ids = (new AccessResolver)
            ->managedOrganizations($user->id)
            ->pluck('id')
            ->all();

        $this->assertEquals([$managed->id], $ids);
    }

    public function testRetiredOrganizationsAreNotManageable()
    {
        $user = $this->createUser('facilitator');

        $org = Organization::create([
            'name' => 'Retired',
            'is_active' => false,
        ]);

        OrganizationMember::create([
            'organization_id' => $org->id,
            'user_id' => $user->id,
            'role' => MemberRole::ADMIN,
        ]);

        $this->assertFalse(
            (new AccessResolver)
                ->managedOrganizations($user->id)
                ->exists()
        );
    }
    public function testAnonymousVisitorCannotManageOrganizations()
    {
        $this->assertFalse(
            (new AccessResolver)
                ->managedOrganizations(null)
                ->exists()
        );
    }

}
