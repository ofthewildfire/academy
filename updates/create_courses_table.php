<?php namespace NiaInteractive\Academy\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

/**
 * CreateCoursesTable Migration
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
        Schema::create('niainteractive_academy_courses', function(Blueprint $table) {
            $table->id();
            $table->foreignId('organization_id')->nullable()->constrained('niainteractive_academy_organizations')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('niainteractive_academy_categories')->restrictOnDelete();
            $table->unsignedBigInteger('author_id')->nullable();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('brief', 300)->nullable();
            $table->longText('description')->nullable();
            $table->string('visibility', 10)->default('private');
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['category_id', 'visibility', 'is_active', 'sort_order']);
        });
    }

    /**
     * down reverses the migration
     */
    public function down()
    {
        Schema::dropIfExists('niainteractive_academy_courses');
    }
};
