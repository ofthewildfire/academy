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
use NiaInteractive\Academy\Models\Node;
use NiaInteractive\Academy\Classes\NodeType;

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
                'title' => 'Introduction to Lorem Ipsum',
                'category_id' => $this->category->id,
            ]
        );

        $saved = $course->fresh();

        $this->assertNotNull($saved);
        $this->assertEquals('Introduction to Lorem Ipsum', $saved->title);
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
                'title' => 'Introduction to Lorem Ipsum',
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
                'title' => 'Introduction to Lorem Ipsum',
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
                'title' => 'Introduction to Lorem Ipsum',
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
                'title' => 'Introduction to Lorem Ipsum',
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
                'title' => 'Introduction to Lorem Ipsum',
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
                'title' => 'Introduction to Lorem Ipsum 123',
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
                'title' => 'Introduction to Lorem Ipsum 123',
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

    public function testOrganizationAdminCanCreateSection()
    {
        $manager = new FacilitatorCourseManager;

        $course = $manager->create(
            $this->user->id,
            $this->org->id,
            [
                'title' => 'Lorem Ipsum 123',
                'category_id' => $this->category->id,
            ]
        );

        $section = $manager->createNode(
            $this->user->id,
            $course->id,
            [
                'title' => 'Week One',
                'type' => NodeType::SECTION,
            ]
        )->fresh();

        $this->assertEquals('Week One', $section->title);
        $this->assertEquals(NodeType::SECTION, $section->type);
        $this->assertEquals($course->id, $section->course_id);
        $this->assertNull($section->parent_id);
    }

    public function testOrganizationAdminCanCreateStandaloneLesson()
    {
        $manager = new FacilitatorCourseManager;

        $course = $manager->create(
            $this->user->id,
            $this->org->id,
            [
                'title' => 'Lorem Ipsum',
                'category_id' => $this->category->id,
            ]
        );

        $lesson = $manager->createNode(
            $this->user->id,
            $course->id,
            [
                'title' => 'Introduction',
                'type' => NodeType::LESSON,
            ]
        )->fresh();

        $this->assertEquals(NodeType::LESSON, $lesson->type);
        $this->assertEquals($course->id, $lesson->course_id);
        $this->assertNull($lesson->parent_id);
    }

    public function testOrganizationAdminCanCreateLessonInsideSection()
    {
        $manager = new FacilitatorCourseManager;

        $course = $manager->create(
            $this->user->id,
            $this->org->id,
            [
                'title' => 'Lorem Ipsum',
                'category_id' => $this->category->id,
            ]
        );

        $section = Node::create([
            'course_id' => $course->id,
            'title' => 'Week One',
            'type' => NodeType::SECTION,
        ]);

        $lesson = $manager->createNode(
            $this->user->id,
            $course->id,
            [
                'title' => 'Introduction to Algebra',
                'type' => NodeType::LESSON,
                'parent_id' => $section->id,
            ]
        )->fresh();

        $this->assertEquals($section->id, $lesson->parent_id);
        $this->assertEquals($course->id, $lesson->course_id);
        $this->assertEquals(NodeType::LESSON, $lesson->type);
    }

    public function testAnonymousVisitorCannotCreateNode()
    {
        $course = Course::create([
            'title' => 'Lorem Ipsum Course',
            'category_id' => $this->category->id,
            'organization_id' => $this->org->id,
        ]);

        $this->expectException(ApplicationException::class);

        (new FacilitatorCourseManager)->createNode(
            null,
            $course->id,
            [
                'title' => 'Lorem Ipsum Lesson',
                'type' => NodeType::LESSON,
            ]
        );
    }

    public function testAdminCannotCreateNodeInAnotherOrganizationsCourse()
    {
        $otherOrg = Organization::create([
            'name' => 'Lorem Ipsum Organization',
        ]);

        $course = Course::create([
            'title' => 'Lorem Ipsum Course',
            'category_id' => $this->category->id,
            'organization_id' => $otherOrg->id,
        ]);

        $this->expectException(ApplicationException::class);

        (new FacilitatorCourseManager)->createNode(
            $this->user->id,
            $course->id,
            [
                'title' => 'Lorem Ipsum Lesson',
                'type' => NodeType::LESSON,
            ]
        );
    }

    public function testCannotCreateLessonUnderAnotherCoursesSection()
    {
        $course = Course::create([
            'title' => 'Lorem Ipsum Course One',
            'category_id' => $this->category->id,
            'organization_id' => $this->org->id,
        ]);

        $otherCourse = Course::create([
            'title' => 'Lorem Ipsum Course Two',
            'category_id' => $this->category->id,
            'organization_id' => $this->org->id,
        ]);

        $section = Node::create([
            'course_id' => $otherCourse->id,
            'title' => 'Lorem Ipsum Section',
            'type' => NodeType::SECTION,
        ]);

        $this->expectException(ValidationException::class);

        (new FacilitatorCourseManager)->createNode(
            $this->user->id,
            $course->id,
            [
                'title' => 'Lorem Ipsum Lesson',
                'type' => NodeType::LESSON,
                'parent_id' => $section->id,
            ]
        );
    }

    public function testCreateNodeCannotOverrideProtectedFields()
    {
        $course = Course::create([
            'title' => 'Lorem Ipsum Course',
            'category_id' => $this->category->id,
            'organization_id' => $this->org->id,
        ]);

        $node = (new FacilitatorCourseManager)->createNode(
            $this->user->id,
            $course->id,
            [
                'title' => 'Lorem Ipsum Lesson',
                'type' => NodeType::LESSON,
                'course_id' => 999,
                'is_active' => false,
                'slug' => 'unauthorized-slug',
            ]
        )->fresh();

        $this->assertEquals($course->id, $node->course_id);
        $this->assertTrue((bool) $node->is_active);
        $this->assertNotEquals('unauthorized-slug', $node->slug);
    }

    public function testNewNodeIsAppendedToItsSiblingGroup()
    {
        $course = Course::create([
            'title' => 'Lorem Ipsum Course',
            'category_id' => $this->category->id,
            'organization_id' => $this->org->id,
        ]);

        $section = Node::create([
            'course_id' => $course->id,
            'title' => 'Lorem Ipsum Section',
            'type' => NodeType::SECTION,
            'sort_order' => 10,
        ]);

        Node::create([
            'course_id' => $course->id,
            'parent_id' => $section->id,
            'title' => 'Lorem Ipsum Lesson One',
            'type' => NodeType::LESSON,
            'sort_order' => 3,
        ]);

        $lesson = (new FacilitatorCourseManager)->createNode(
            $this->user->id,
            $course->id,
            [
                'title' => 'Lorem Ipsum Lesson Two',
                'type' => NodeType::LESSON,
                'parent_id' => $section->id,
            ]
        )->fresh();

        $this->assertEquals(4, $lesson->sort_order);
    }

    public function testOrdinaryMemberCannotCreateNode()
    {
        $member = $this->createUser('ordinarymember');

        OrganizationMember::create([
            'organization_id' => $this->org->id,
            'user_id' => $member->id,
            'role' => MemberRole::MEMBER,
        ]);

        $course = Course::create([
            'title' => 'Lorem Ipsum Course',
            'category_id' => $this->category->id,
            'organization_id' => $this->org->id,
        ]);

        $this->expectException(ApplicationException::class);

        (new FacilitatorCourseManager)->createNode(
            $member->id,
            $course->id,
            [
                'title' => 'Lorem Ipsum Lesson',
                'type' => NodeType::LESSON,
            ]
        );
    }

    public function testCannotCreateSectionInsideSection()
    {
        $course = Course::create([
            'title' => 'Lorem Ipsum Course',
            'category_id' => $this->category->id,
            'organization_id' => $this->org->id,
        ]);

        $section = Node::create([
            'course_id' => $course->id,
            'title' => 'Lorem Ipsum Section One',
            'type' => NodeType::SECTION,
        ]);

        $this->expectException(ValidationException::class);

        (new FacilitatorCourseManager)->createNode(
            $this->user->id,
            $course->id,
            [
                'title' => 'Lorem Ipsum Section Two',
                'type' => NodeType::SECTION,
                'parent_id' => $section->id,
            ]
        );
    }

    public function testFirstNodeStartsAtPositionOne()
    {
        $course = Course::create([
            'title' => 'Lorem Ipsum Course',
            'category_id' => $this->category->id,
            'organization_id' => $this->org->id,
        ]);

        $node = (new FacilitatorCourseManager)->createNode(
            $this->user->id,
            $course->id,
            [
                'title' => 'Lorem Ipsum Section',
                'type' => NodeType::SECTION,
            ]
        )->fresh();

        $this->assertEquals(1, $node->sort_order);
    }

    public function testRootNodeOrderingIgnoresNestedLessons()
    {
        $course = Course::create([
            'title' => 'Lorem Ipsum Course',
            'category_id' => $this->category->id,
            'organization_id' => $this->org->id,
        ]);

        $section = Node::create([
            'course_id' => $course->id,
            'title' => 'Lorem Ipsum Section',
            'type' => NodeType::SECTION,
            'sort_order' => 5,
        ]);

        Node::create([
            'course_id' => $course->id,
            'parent_id' => $section->id,
            'title' => 'Lorem Ipsum Lesson One',
            'type' => NodeType::LESSON,
            'sort_order' => 20,
        ]);

        $node = (new FacilitatorCourseManager)->createNode(
            $this->user->id,
            $course->id,
            [
                'title' => 'Lorem Ipsum Lesson Two',
                'type' => NodeType::LESSON,
            ]
        )->fresh();

        $this->assertEquals(6, $node->sort_order);
    }

    public function testAdminCanUpdateLessonContent()
    {
        $course = Course::create([
            'title' => 'Lorem Ipsum Course',
            'category_id' => $this->category->id,
            'organization_id' => $this->org->id,
        ]);

        $lesson = Node::create([
            'course_id' => $course->id,
            'title' => 'Lorem Ipsum Lesson',
            'type' => NodeType::LESSON,
        ]);

        $updated = (new FacilitatorCourseManager)->updateNode(
            $this->user->id,
            $course->id,
            $lesson->id,
            [
                'title' => 'Updated Lorem Ipsum Lesson',
                'brief' => 'Lorem ipsum introduction.',
                'content' => '<p>Lorem ipsum lesson content.</p>',
            ]
        )->fresh();

        $this->assertEquals(
            'Updated Lorem Ipsum Lesson',
            $updated->title
        );

        $this->assertEquals(
            'Lorem ipsum introduction.',
            $updated->brief
        );

        $this->assertEquals(
            '<p>Lorem ipsum lesson content.</p>',
            $updated->content
        );
    }

    public function testCannotUpdateNodeFromAnotherCourse()
    {
        $course = Course::create([
            'title' => 'Lorem Ipsum Course One',
            'category_id' => $this->category->id,
            'organization_id' => $this->org->id,
        ]);

        $otherCourse = Course::create([
            'title' => 'Lorem Ipsum Course Two',
            'category_id' => $this->category->id,
            'organization_id' => $this->org->id,
        ]);

        $lesson = Node::create([
            'course_id' => $otherCourse->id,
            'title' => 'Lorem Ipsum Lesson',
            'type' => NodeType::LESSON,
        ]);

        $this->expectException(ApplicationException::class);

        (new FacilitatorCourseManager)->updateNode(
            $this->user->id,
            $course->id,
            $lesson->id,
            ['content' => '<p>Updated content.</p>']
        );
    }

    public function testAnonymousVisitorCannotUpdateNode()
    {
        $course = Course::create([
            'title' => 'Lorem Ipsum Course',
            'category_id' => $this->category->id,
            'organization_id' => $this->org->id,
        ]);

        $lesson = Node::create([
            'course_id' => $course->id,
            'title' => 'Lorem Ipsum Lesson',
            'type' => NodeType::LESSON,
        ]);

        $this->expectException(ApplicationException::class);

        (new FacilitatorCourseManager)->updateNode(
            null,
            $course->id,
            $lesson->id,
            ['content' => '<p>Updated content.</p>']
        );
    }

    public function testUpdateNodeCannotOverrideProtectedFields()
    {
        $course = Course::create([
            'title' => 'Lorem Ipsum Course',
            'category_id' => $this->category->id,
            'organization_id' => $this->org->id,
        ]);

        $lesson = Node::create([
            'course_id' => $course->id,
            'title' => 'Lorem Ipsum Lesson',
            'type' => NodeType::LESSON,
            'is_active' => true,
            'sort_order' => 5,
        ])->fresh();

        $updated = (new FacilitatorCourseManager)->updateNode(
            $this->user->id,
            $course->id,
            $lesson->id,
            [
                'content' => '<p>Updated content.</p>',
                'course_id' => 999,
                'type' => NodeType::SECTION,
                'is_active' => false,
                'sort_order' => 100,
                'slug' => 'unauthorized-slug',
            ]
        )->fresh();

        $this->assertEquals($course->id, $updated->course_id);
        $this->assertEquals(NodeType::LESSON, $updated->type);
        $this->assertTrue((bool) $updated->is_active);
        $this->assertEquals(5, $updated->sort_order);
        $this->assertEquals($lesson->slug, $updated->slug);
        $this->assertEquals(
            '<p>Updated content.</p>',
            $updated->content
        );
    }

    public function testAdminCanArchiveAndRestoreLesson()
    {
        $manager = new FacilitatorCourseManager;

        $course = $manager->create(
            $this->user->id,
            $this->org->id,
            [
                'title' => 'Lorem Ipsum Course',
                'category_id' => $this->category->id,
            ]
        );

        $lesson = $manager->createNode(
            $this->user->id,
            $course->id,
            [
                'title' => 'Lorem Ipsum Lesson',
                'type' => NodeType::LESSON,
            ]
        );

        $manager->archiveNode(
            $this->user->id,
            $course->id,
            $lesson->id
        );

        $this->assertFalse((bool) $lesson->fresh()->is_active);

        $manager->restoreNode(
            $this->user->id,
            $course->id,
            $lesson->id
        );

        $this->assertTrue((bool) $lesson->fresh()->is_active);
    }

    public function testAdminCanMoveNodeUpAndDown()
    {
        $manager = new FacilitatorCourseManager;

        $course = $manager->create(
            $this->user->id,
            $this->org->id,
            [
                'title' => 'Lorem Ipsum Course',
                'category_id' => $this->category->id,
            ]
        );

        $first = $manager->createNode(
            $this->user->id,
            $course->id,
            [
                'title' => 'Lorem Ipsum Section',
                'type' => NodeType::SECTION,
            ]
        );

        $second = $manager->createNode(
            $this->user->id,
            $course->id,
            [
                'title' => 'Lorem Ipsum Lesson',
                'type' => NodeType::LESSON,
            ]
        );

        $manager->moveNode(
            $this->user->id,
            $course->id,
            $second->id,
            'up'
        );

        $this->assertEquals(1, $second->fresh()->sort_order);
        $this->assertEquals(2, $first->fresh()->sort_order);

        $manager->moveNode(
            $this->user->id,
            $course->id,
            $second->id,
            'down'
        );

        $this->assertEquals(2, $second->fresh()->sort_order);
        $this->assertEquals(1, $first->fresh()->sort_order);
    }

    public function testMovingLessonOnlyAffectsItsSiblings()
    {
        $manager = new FacilitatorCourseManager;

        $course = $manager->create(
            $this->user->id,
            $this->org->id,
            [
                'title' => 'Lorem Ipsum Course',
                'category_id' => $this->category->id,
            ]
        );

        $section = $manager->createNode(
            $this->user->id,
            $course->id,
            [
                'title' => 'Lorem Ipsum Section',
                'type' => NodeType::SECTION,
            ]
        );

        $first = $manager->createNode(
            $this->user->id,
            $course->id,
            [
                'title' => 'Lorem Ipsum Lesson One',
                'type' => NodeType::LESSON,
                'parent_id' => $section->id,
            ]
        );

        $second = $manager->createNode(
            $this->user->id,
            $course->id,
            [
                'title' => 'Lorem Ipsum Lesson Two',
                'type' => NodeType::LESSON,
                'parent_id' => $section->id,
            ]
        );

        $standalone = $manager->createNode(
            $this->user->id,
            $course->id,
            [
                'title' => 'Lorem Ipsum Lesson Three',
                'type' => NodeType::LESSON,
            ]
        );

        $manager->moveNode(
            $this->user->id,
            $course->id,
            $second->id,
            'up'
        );

        $this->assertEquals(1, $second->fresh()->sort_order);
        $this->assertEquals(2, $first->fresh()->sort_order);
        $this->assertEquals(1, $section->fresh()->sort_order);
        $this->assertEquals(2, $standalone->fresh()->sort_order);
        $this->assertEquals($section->id, $second->fresh()->parent_id);
    }
}
