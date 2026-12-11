<?php namespace NiaInteractive\Academy\Tests;

use NiaInteractive\Academy\Models\Organization;
use NiaInteractive\Academy\Models\OrganizationMember;
use NiaInteractive\Academy\Classes\MemberRole;
use October\Rain\Exception\ValidationException;

require_once __DIR__ . '/AcademyTest.php';

class OrganizationMemberTest extends AcademyTest
{
    protected $org;
    protected $user;
    public function setUp(): void
    {
        parent::setUp();

        $this->org = Organization::create([
            'name' => 'Test Organization',
        ]);

        $this->user = $this->createUser();
    }

    public function testValidMembershipSaves()
    {
        $membership = OrganizationMember::create([
            'organization_id' => $this->org->id,
            'user_id' => $this->user->id,
            'role' => MemberRole::MEMBER,
        ]);

        $this->assertEquals(MemberRole::MEMBER, $membership->fresh()->role);
    }

    public function testAdminMembershipSaves()
    {
        $membership = OrganizationMember::create([
            'organization_id' => $this->org->id,
            'user_id' => $this->user->id,
            'role' => MemberRole::ADMIN,
        ]);

        $this->assertEquals(MemberRole::ADMIN, $membership->fresh()->role);
    }

    public function testInvalidRoleIsRefused()
    {
        $this->expectException(ValidationException::class);

        OrganizationMember::create([
            'organization_id' => $this->org->id,
            'user_id' => $this->user->id,
            'role' => 'owner',
        ]);
    }

    public function testDuplicateMembershipIsRefused()
    {
        OrganizationMember::create([
            'organization_id' => $this->org->id,
            'user_id' => $this->user->id,
            'role' => MemberRole::MEMBER,
        ]);

        $this->expectException(ValidationException::class);

        OrganizationMember::create([
            'organization_id' => $this->org->id,
            'user_id' => $this->user->id,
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
            'user_id' => $this->user->id,
            'role' => MemberRole::MEMBER,
        ]);

        OrganizationMember::create([
            'organization_id' => $other->id,
            'user_id' => $this->user->id,
            'role' => MemberRole::MEMBER,
        ]);

        $this->assertEquals(2, OrganizationMember::count());
    }

    public function testMemberCanBePromotedToAdmin()
    {
        $membership = OrganizationMember::create([
            'organization_id' => $this->org->id,
            'user_id' => $this->user->id,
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
            'user_id' => $this->user->id,
        ]);

        $this->assertEquals(MemberRole::MEMBER, $membership->fresh()->role);
    }

    public function testNonexistentUserIsRefused()
    {
        $this->expectException(ValidationException::class);

        OrganizationMember::create([
            'organization_id' => $this->org->id,
            'user_id' => 999999,
            'role' => MemberRole::MEMBER,
        ]);
    }
}
