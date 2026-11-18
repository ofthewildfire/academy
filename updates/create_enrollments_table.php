<?php namespace NiaInteractive\Academy\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

/**
 * CreateEnrollmentsTable Migration
 *
 * @link https://docs.octobercms.com/4.x/extend/database/structure.html
 */
return new class extends Migration
{
    /**
     * up builds the migration
     */
    public function up()
    {
        Schema::create('niainteractive_academy_enrollments', function(Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('niainteractive_academy_courses')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->foreignId('organization_id')->nullable()->constrained('niainteractive_academy_organizations')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['course_id', 'user_id']);
            $table->unique(['course_id', 'organization_id'], 'enrollments_course_org_unique');
            $table->index('user_id');
        });
    }

    /**
     * down reverses the migration
     */
    public function down()
    {
        Schema::dropIfExists('niainteractive_academy_enrollments');
    }
};
