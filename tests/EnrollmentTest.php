<?php namespace NiaInteractive\Academy\Tests;

use NiaInteractive\Academy\Models\Category;
use NiaInteractive\Academy\Models\Course;
use NiaInteractive\Academy\Models\Enrollment;
use NiaInteractive\Academy\Models\Organization;
use October\Rain\Exception\ValidationException;

require_once __DIR__ . '/AcademyTest.php';

class EnrollmentTest extends AcademyTest
{
    protected $course;
    protected $org;

    public function setUp(): void
    {
        parent::setUp();

        $category = Category::create(['name' => 'Enrollments']);
        $this->course = Course::create(['category_id' => $category->id, 'title' => 'Enroll course']);
        $this->org = Organization::create(['name' => 'Enroll org']);
    }

    public function testUserOnlySaves()
    {
        Enrollment::create(['course_id' => $this->course->id, 'user_id' => 1]);

        $this->assertEquals(1, Enrollment::count());
    }

    public function testOrganizationOnlySaves()
    {
        Enrollment::create(['course_id' => $this->course->id, 'organization_id' => $this->org->id]);

        $this->assertEquals(1, Enrollment::count());
    }

    public function testBothAreRefused()
    {
        $this->expectException(ValidationException::class);

        Enrollment::create([
            'course_id' => $this->course->id,
            'user_id' => 1,
            'organization_id' => $this->org->id,
        ]);
    }

    public function testNeitherIsRefused()
    {
        $this->expectException(ValidationException::class);

        Enrollment::create(['course_id' => $this->course->id]);
    }

    public function testUpdateThatAddsAnOrganizationIsRefused()
    {
        $enrollment = Enrollment::create(['course_id' => $this->course->id, 'user_id' => 1]);
        $enrollment->organization_id = $this->org->id;

        $this->expectException(ValidationException::class);

        $enrollment->save();
    }

    public function testSecondIdenticalUserEnrollmentIsRefused()
    {
        Enrollment::create(['course_id' => $this->course->id, 'user_id' => 1]);

        $this->expectException(ValidationException::class);

        Enrollment::create(['course_id' => $this->course->id, 'user_id' => 1]);
    }

    public function testSecondIdenticalOrganizationEnrollmentIsRefused()
    {
        Enrollment::create(['course_id' => $this->course->id, 'organization_id' => $this->org->id]);

        $this->expectException(ValidationException::class);

        Enrollment::create(['course_id' => $this->course->id, 'organization_id' => $this->org->id]);
    }

    public function testSameUserCanBeEnrolledInTwoCourses()
    {
        $category = Category::create(['name' => 'Second']);
        $other = Course::create(['category_id' => $category->id, 'title' => 'Other course']);

        Enrollment::create(['course_id' => $this->course->id, 'user_id' => 1]);
        Enrollment::create(['course_id' => $other->id, 'user_id' => 1]);

        $this->assertEquals(2, Enrollment::count());
    }

    public function testBlankUserIsStoredAsNull()
    {
        $enrollment = Enrollment::create([
            'course_id' => $this->course->id,
            'user_id' => '',
            'organization_id' => $this->org->id,
        ]);

        $this->assertNull($enrollment->fresh()->user_id);
    }
}
