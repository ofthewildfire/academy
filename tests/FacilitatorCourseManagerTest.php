<?php namespace NiaInteractive\Academy\Tests;

use October\Rain\Exception\ValidationException;
use NiaInteractive\Academy\Classes\Visibility;
use October\Rain\Exception\ApplicationException;
use NiaInteractive\Academy\Classes\FacilitatorCourseManager;
use NiaInteractive\Academy\Classes\MemberRole;
use NiaInteractive\Academy\Models\Category;
use NiaInteractive\Academy\Models\Course;
use NiaInteractive\Academy\Models\Organization;
use NiaInteractive\Academy\Models\OrganizationMember;

require_once __DIR__ . '/AcademyTest.php';

class FacilitatorCourseManagerTest extends AcademyTest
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

    public function testOrganizationAdminCanCreateCourse()
    {
        $course = (new FacilitatorCourseManager)->create(
            $this->user->id,
            $this->org->id,
            [
                'title' => 'Introduction to Mathematics',
                'category_id' => $this->category->id,
            ]
        );

        $saved = $course->fresh();

        $this->assertNotNull($saved);
        $this->assertEquals('Introduction to Mathematics', $saved->title);
        $this->assertEquals($this->org->id, $saved->organization_id);
        $this->assertEquals($this->user->id, $saved->author_id);
    }

    public function testOrdinaryMemberCannotCreateCourse()
    {
        $member = $this->createUser('ordinarymember');

        OrganizationMember::create([
            'organization_id' => $this->org->id,
            'user_id' => $member->id,
            'role' => MemberRole::MEMBER,
        ]);

        $this->expectException(ApplicationException::class);

        (new FacilitatorCourseManager)->create(
            $member->id,
            $this->org->id,
            [
                'title' => 'Unauthorized Course',
                'category_id' => $this->category->id,
            ]
        );
    }

    public function testAdminCannotCreateCourseForAnotherOrganization()
    {
        $otherOrg = Organization::create([
            'name' => 'Other Organization',
        ]);

        $this->expectException(ApplicationException::class);

        (new FacilitatorCourseManager)->create(
            $this->user->id,
            $otherOrg->id,
            [
                'title' => 'Unauthorized Course',
                'category_id' => $this->category->id,
            ]
        );
    }

    public function testAnonymousVisitorCannotCreateCourse()
    {
        $this->expectException(ApplicationException::class);

        (new FacilitatorCourseManager)->create(
            null,
            $this->org->id,
            [
                'title' => 'Unauthorized Course',
                'category_id' => $this->category->id,
            ]
        );
    }

    public function testAdminCannotCreateCourseForRetiredOrganization()
    {
        $this->org->is_active = false;
        $this->org->save();

        $this->expectException(ApplicationException::class);

        (new FacilitatorCourseManager)->create(
            $this->user->id,
            $this->org->id,
            [
                'title' => 'Unauthorized Course',
                'category_id' => $this->category->id,
            ]
        );
    }

    public function testNewCourseIsPrivateAndActive()
    {
        $course = (new FacilitatorCourseManager)->create(
            $this->user->id,
            $this->org->id,
            [
                'title' => 'Introduction to Mathematics',
                'category_id' => $this->category->id,
            ]
        )->fresh();

        $this->assertEquals('private', $course->visibility);
        $this->assertTrue((bool) $course->is_active);
    }

    public function testCannotOverrideProtectedCourseFields()
    {
        $otherUser = $this->createUser('otherauthor');

        $otherOrg = Organization::create([
            'name' => 'Other Organization',
        ]);

        $course = (new FacilitatorCourseManager)->create(
            $this->user->id,
            $this->org->id,
            [
                'title' => 'Introduction to Mathematics',
                'category_id' => $this->category->id,
                'organization_id' => $otherOrg->id,
                'author_id' => $otherUser->id,
                'visibility' => 'public',
                'is_active' => false,
            ]
        )->fresh();

        $this->assertEquals($this->org->id, $course->organization_id);
        $this->assertEquals($this->user->id, $course->author_id);
        $this->assertEquals('private', $course->visibility);
        $this->assertTrue((bool) $course->is_active);
    }

    public function testOrganizationAdminCanUpdateCourse()
    {
        $manager = new FacilitatorCourseManager;

        $course = $manager->create(
            $this->user->id,
            $this->org->id,
            [
                'title' => 'Original Title',
                'category_id' => $this->category->id,
            ]
        );

        $originalSlug = $course->slug;

        $updated = $manager->update(
            $this->user->id,
            $course->id,
            [
                'title' => 'Updated Title',
                'brief' => 'An updated course introduction.',
            ]
        )->fresh();

        $this->assertEquals('Updated Title', $updated->title);
        $this->assertEquals('An updated course introduction.', $updated->brief);
        $this->assertEquals($originalSlug, $updated->slug);
    }

    public function testOrdinaryMemberCannotUpdateCourse()
    {
        $member = $this->createUser('ordinarymember');

        OrganizationMember::create([
            'organization_id' => $this->org->id,
            'user_id' => $member->id,
            'role' => MemberRole::MEMBER,
        ]);

        $course = Course::create([
            'title' => 'Original Title',
            'category_id' => $this->category->id,
            'organization_id' => $this->org->id,
        ]);

        $this->expectException(ApplicationException::class);

        (new FacilitatorCourseManager)->update(
            $member->id,
            $course->id,
            ['title' => 'Unauthorized Change']
        );
    }

    public function testAdminCannotUpdateAnotherOrganizationsCourse()
    {
        $otherOrg = Organization::create([
            'name' => 'Other Organization',
        ]);

        $course = Course::create([
            'title' => 'Original Title',
            'category_id' => $this->category->id,
            'organization_id' => $otherOrg->id,
        ]);

        $this->expectException(ApplicationException::class);

        (new FacilitatorCourseManager)->update(
            $this->user->id,
            $course->id,
            ['title' => 'Unauthorized Change']
        );
    }

    public function testAdminCannotUpdateAcademyWideCourse()
    {
        $course = Course::create([
            'title' => 'Academy Course',
            'category_id' => $this->category->id,
        ]);

        $this->expectException(ApplicationException::class);

        (new FacilitatorCourseManager)->update(
            $this->user->id,
            $course->id,
            ['title' => 'Unauthorized Change']
        );
    }

    public function testAnonymousVisitorCannotUpdateCourse()
    {
        $course = Course::create([
            'title' => 'Original Title',
            'category_id' => $this->category->id,
            'organization_id' => $this->org->id,
        ]);

        $this->expectException(ApplicationException::class);

        (new FacilitatorCourseManager)->update(
            null,
            $course->id,
            ['title' => 'Unauthorized Change']
        );
    }

    public function testAdminCannotUpdateRetiredOrganizationsCourse()
    {
        $course = Course::create([
            'title' => 'Original Title',
            'category_id' => $this->category->id,
            'organization_id' => $this->org->id,
        ]);

        $this->org->is_active = false;
        $this->org->save();

        $this->expectException(ApplicationException::class);

        (new FacilitatorCourseManager)->update(
            $this->user->id,
            $course->id,
            ['title' => 'Unauthorized Change']
        );
    }

    public function testUpdateCannotOverrideProtectedFields()
    {
        $manager = new FacilitatorCourseManager;

        $course = $manager->create(
            $this->user->id,
            $this->org->id,
            [
                'title' => 'Original Title',
                'category_id' => $this->category->id,
            ]
        );

        $originalSlug = $course->slug;

        $updated = $manager->update(
            $this->user->id,
            $course->id,
            [
                'title' => 'Updated Title',
                'organization_id' => null,
                'author_id' => null,
                'slug' => 'changed-slug',
                'visibility' => 'public',
                'is_active' => false,
            ]
        )->fresh();

        $this->assertEquals('Updated Title', $updated->title);
        $this->assertEquals($this->org->id, $updated->organization_id);
        $this->assertEquals($this->user->id, $updated->author_id);
        $this->assertEquals($originalSlug, $updated->slug);
        $this->assertEquals('private', $updated->visibility);
        $this->assertTrue((bool) $updated->is_active);
    }

    public function testOrganizationAdminCanArchiveCourse()
    {
        $manager = new FacilitatorCourseManager;

        $course = $manager->create(
            $this->user->id,
            $this->org->id,
            [
                'title' => 'Introduction to Mathematics',
                'category_id' => $this->category->id,
            ]
        );

        $archived = $manager->archive(
            $this->user->id,
            $course->id
        )->fresh();

        $this->assertNotNull($archived);
        $this->assertFalse((bool) $archived->is_active);
        $this->assertEquals($course->id, $archived->id);
    }

    public function testOrganizationAdminCanRestoreCourse()
    {
        $manager = new FacilitatorCourseManager;

        $course = $manager->create(
            $this->user->id,
            $this->org->id,
            [
                'title' => 'Lorem Ipsum Test Positive Action',
                'category_id' => $this->category->id,
            ]
        );

        $manager->archive($this->user->id, $course->id);

        $restored = $manager->restore(
            $this->user->id,
            $course->id
        )->fresh();

        $this->assertTrue((bool) $restored->is_active);
        $this->assertEquals($course->id, $restored->id);
    }

    public function testAdminCannotArchiveAnotherOrganizationsCourse()
    {
        $otherOrg = Organization::create([
            'name' => 'Other Organization',
        ]);

        $course = Course::create([
            'title' => 'Other Course',
            'category_id' => $this->category->id,
            'organization_id' => $otherOrg->id,
        ]);

        $this->expectException(ApplicationException::class);

        (new FacilitatorCourseManager)->archive(
            $this->user->id,
            $course->id
        );
    }

    public function testAdminCannotRestoreAnotherOrganizationsCourse()
    {
        $otherOrg = Organization::create([
            'name' => 'Other Organization',
        ]);

        $course = Course::create([
            'title' => 'Other Course',
            'category_id' => $this->category->id,
            'organization_id' => $otherOrg->id,
            'is_active' => false,
        ]);

        $this->expectException(ApplicationException::class);

        (new FacilitatorCourseManager)->restore(
            $this->user->id,
            $course->id
        );
    }

    public function testOrganizationAdminCanPublishCourse()
    {
        $manager = new FacilitatorCourseManager;

        $course = $manager->create(
            $this->user->id,
            $this->org->id,
            [
                'title' => 'Introduction to Mathematics',
                'category_id' => $this->category->id,
            ]
        );

        $published = $manager->changeVisibility(
            $this->user->id,
            $course->id,
            Visibility::PUBLIC
        )->fresh();

        $this->assertEquals(Visibility::PUBLIC, $published->visibility);
    }


    public function testOrganizationAdminCanChangeCourseVisibility()
    {
        $manager = new FacilitatorCourseManager;

        $course = $manager->create(
            $this->user->id,
            $this->org->id,
            [
                'title' => 'Introduction to Mathematics',
                'category_id' => $this->category->id,
            ]
        );

        foreach (Visibility::all() as $visibility) {
            $updated = $manager->changeVisibility(
                $this->user->id,
                $course->id,
                $visibility
            )->fresh();

            $this->assertEquals($visibility, $updated->visibility);
        }
    }

    public function testInvalidVisibilityIsRejected()
    {
        $manager = new FacilitatorCourseManager;

        $course = $manager->create(
            $this->user->id,
            $this->org->id,
            [
                'title' => 'Introduction to Mathematics',
                'category_id' => $this->category->id,
            ]
        );

        $this->expectException(ValidationException::class);

        $manager->changeVisibility(
            $this->user->id,
            $course->id,
            'invalid'
        );
    }

    public function testAdminCannotChangeAnotherOrganizationsCourseVisibility()
    {
        $otherOrg = Organization::create([
            'name' => 'Other Organization',
        ]);

        $course = Course::create([
            'title' => 'Other Course',
            'category_id' => $this->category->id,
            'organization_id' => $otherOrg->id,
        ]);

        $this->expectException(ApplicationException::class);

        (new FacilitatorCourseManager)->changeVisibility(
            $this->user->id,
            $course->id,
            Visibility::PUBLIC
        );
    }
    public function testChangingVisibilityDoesNotRestoreArchivedCourse()
    {
        $manager = new FacilitatorCourseManager;

        $course = $manager->create(
            $this->user->id,
            $this->org->id,
            [
                'title' => 'Introduction to Mathematics',
                'category_id' => $this->category->id,
            ]
        );

        $manager->archive($this->user->id, $course->id);

        $updated = $manager->changeVisibility(
            $this->user->id,
            $course->id,
            Visibility::PUBLIC
        )->fresh();

        $this->assertEquals(Visibility::PUBLIC, $updated->visibility);
        $this->assertFalse((bool) $updated->is_active);
    }

}
