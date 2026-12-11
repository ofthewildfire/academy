<?php namespace NiaInteractive\Academy\Tests;

use NiaInteractive\Academy\Models\Organization;
use NiaInteractive\Academy\Models\OrganizationMember;
use NiaInteractive\Academy\Classes\MemberRole;
use October\Rain\Exception\ValidationException;

require_once __DIR__ . '/AcademyTest.php';

class OrganizationMemberTest extends AcademyTest
{
    protected $org;

    public function setUp(): void
    {
        parent::setUp();

        $this->org = Organization::create([
            'name' => 'Test Organization'
        ]);
    }

    public function testValidMembershipSaves()
    {
        $membership = OrganizationMember::create([
            'organization_id' => $this->org->id,
            'user_id' => 1,
            'role' => MemberRole::MEMBER,
        ]);

        $this->assertEquals(MemberRole::MEMBER, $membership->fresh()->role);
    }

    public function testAdminMembershipSaves()
    {
        $membership = OrganizationMember::create([
            'organization_id' => $this->org->id,
            'user_id' => 1,
            'role' => MemberRole::ADMIN,
        ]);

        $this->assertEquals(MemberRole::ADMIN, $membership->fresh()->role);
    }

    public function testInvalidRoleIsRefused()
    {
        $this->expectException(ValidationException::class);

        OrganizationMember::create([
            'organization_id' => $this->org->id,
            'user_id' => 1,
            'role' => 'owner',
        ]);
    }

    public function testDuplicateMembershipIsRefused()
    {
        OrganizationMember::create([
            'organization_id' => $this->org->id,
            'user_id' => 1,
            'role' => MemberRole::MEMBER,
        ]);

        $this->expectException(ValidationException::class);

        OrganizationMember::create([
            'organization_id' => $this->org->id,
            'user_id' => 1,
            'role' => MemberRole::ADMIN,
        ]);
    }

    public function testUserCanBelongToMultipleOrganizations()
    {
        $other = Organization::create([
            'name' => 'Second Organization'
        ]);

        OrganizationMember::create([
            'organization_id' => $this->org->id,
            'user_id' => 1,
            'role' => MemberRole::MEMBER,
        ]);

        OrganizationMember::create([
            'organization_id' => $other->id,
            'user_id' => 1,
            'role' => MemberRole::MEMBER,
        ]);

        $this->assertEquals(2, OrganizationMember::count());
    }

    public function testMemberCanBePromotedToAdmin()
    {
        $membership = OrganizationMember::create([
            'organization_id' => $this->org->id,
            'user_id' => 1,
            'role' => MemberRole::MEMBER,
        ]);

        $membership->role = MemberRole::ADMIN;
        $membership->save();

        $this->assertEquals(MemberRole::ADMIN, $membership->fresh()->role);
    }

    public function testDefaultRoleIsMember()
    {
        $membership = OrganizationMember::create([
            'organization_id' => $this->org->id,
            'user_id' => 1,
        ]);

        $this->assertEquals(MemberRole::MEMBER, $membership->fresh()->role);
    }
}
