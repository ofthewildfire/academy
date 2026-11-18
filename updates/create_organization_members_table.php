<?php namespace NiaInteractive\Academy\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

/**
 * CreateOrganizationMembersTable Migration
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
        Schema::create('niainteractive_academy_organization_members', function(Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('organization_id');
            $table->foreign('organization_id', 'org_members_org_fk')->references('id')->on('niainteractive_academy_organizations')->cascadeOnDelete();
            $table->unsignedBigInteger('user_id');
            $table->string('role', 10)->default('member');
            $table->timestamps();

            $table->unique(['organization_id', 'user_id'], 'org_members_org_user_unique');
            $table->index('user_id');
        });
    }

    /**
     * down reverses the migration
     */
    public function down()
    {
        Schema::dropIfExists('niainteractive_academy_organization_members');
    }
};
