<?php namespace NiaInteractive\Academy\Updates;

use Schema;
use October\Rain\Database\Schema\Blueprint;
use October\Rain\Database\Updates\Migration;

/**
 * CreateLessonViewsTable Migration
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
        Schema::create('niainteractive_academy_lesson_views', function(Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->foreignId('node_id')->constrained('niainteractive_academy_nodes')->cascadeOnDelete();
            $table->timestamp('first_viewed_at')->useCurrent();

            $table->unique(['user_id', 'node_id']);
        });
    }

    /**
     * down reverses the migration
     */
    public function down()
    {
        Schema::dropIfExists('niainteractive_academy_lesson_views');
    }
};
