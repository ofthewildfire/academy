<?php namespace NiaInteractive\Academy\Tests;

use NiaInteractive\Academy\Classes\FacilitatorDashboardBuilder;
use NiaInteractive\Academy\Classes\MemberRole;
use NiaInteractive\Academy\Models\Category;
use NiaInteractive\Academy\Models\Course;
use NiaInteractive\Academy\Models\Organization;
use NiaInteractive\Academy\Models\OrganizationMember;

require_once __DIR__ . '/AcademyTest.php';

class FacilitatorDashboardBuilderTest extends AcademyTest
{
    protected $user;
    protected $category;
    protected $org;

    public function setUp(): void
    {
        parent::setUp();

        $this->user = $this->createUser('facilitator');
        $this->category = Category::create(['name' => 'Learning']);
        $this->org = Organization::create(['name' => 'My Organization']);

        OrganizationMember::create([
            'organization_id' => $this->org->id,
            'user_id' => $this->user->id,
            'role' => MemberRole::ADMIN,
        ]);
    }

    public function testAnonymousVisitorGetsNothing()
    {
        $this->assertEquals(
            [],
            (new FacilitatorDashboardBuilder)->forUser(null)
        );
    }

    public function testFacilitatorSeesTheirOrganization()
    {
        $items = (new FacilitatorDashboardBuilder)
            ->forUser($this->user->id);

        $this->assertCount(1, $items);
        $this->assertEquals(
            $this->org->id,
            $items[0]['organization']->id
        );
    }

    public function testFacilitatorOnlySeesTheirOwnCourses()
    {
        $otherOrg = Organization::create(['name' => 'Other Organization']);

        $course = Course::create([
            'title' => 'My Course',
            'category_id' => $this->category->id,
            'organization_id' => $this->org->id,
        ]);

        Course::create([
            'title' => 'Other Course',
            'category_id' => $this->category->id,
            'organization_id' => $otherOrg->id,
        ]);

        Course::create([
            'title' => 'Academy Course',
            'category_id' => $this->category->id,
        ]);

        $items = (new FacilitatorDashboardBuilder)
            ->forUser($this->user->id);

        $this->assertCount(1, $items);
        $this->assertCount(1, $items[0]['courses']);
        $this->assertEquals(
            $course->id,
            $items[0]['courses']->first()->id
        );
    }

    public function testOrdinaryMemberGetsNothing()
    {
        $member = $this->createUser('ordinarymember');

        OrganizationMember::create([
            'organization_id' => $this->org->id,
            'user_id' => $member->id,
            'role' => MemberRole::MEMBER,
        ]);

        $this->assertEquals(
            [],
            (new FacilitatorDashboardBuilder)->forUser($member->id)
        );
    }

    public function testFacilitatorSeesArchivedCourses()
    {
        $course = Course::create([
            'title' => 'Archived Course',
            'category_id' => $this->category->id,
            'organization_id' => $this->org->id,
            'is_active' => false,
        ]);

        $items = (new FacilitatorDashboardBuilder)
            ->forUser($this->user->id);

        $this->assertCount(1, $items[0]['courses']);
        $this->assertEquals(
            $course->id,
            $items[0]['courses']->first()->id
        );
    }
}
