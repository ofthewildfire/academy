<?php namespace NiaInteractive\Academy\Models;

use Model;

/**
 * LessonView Model
 *
 * @link https://docs.octobercms.com/4.x/extend/system/models.html
 */
class LessonView extends Model
{
    use \October\Rain\Database\Traits\Validation;
    protected $guarded = ['id'];
    /**
     * @var string table name
     */
    public $table = 'niainteractive_academy_lesson_views';
    public $timestamps = false;
    /**
     * @var array rules for validation
     */
    public $rules = [];

    public $belongsTo = [
        'node' => [\NiaInteractive\Academy\Models\Node::class]
    ];
}
