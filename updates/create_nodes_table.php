<?php namespace NiaInteractive\Academy\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

/**
 * CreateNodesTable Migration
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
        Schema::create('niainteractive_academy_nodes', function(Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained('niainteractive_academy_courses')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('niainteractive_academy_nodes')->cascadeOnDelete();
            $table->string('type', 10)->default('lesson');
            $table->string('title');
            $table->string('slug');
            $table->string('brief')->nullable();
            $table->longText('content')->nullable();
            $table->string('visibility', 10)->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['course_id', 'slug']);
            $table->index(['course_id', 'parent_id', 'sort_order']);
        });
    }

    /**
     * down reverses the migration
     */
    public function down()
    {
        Schema::dropIfExists('niainteractive_academy_nodes');
    }
};
