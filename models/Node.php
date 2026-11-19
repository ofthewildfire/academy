<?php namespace NiaInteractive\Academy\Models;

use Model;

/**
 * Node Model
 *
 * @link https://docs.octobercms.com/4.x/extend/system/models.html
 */
class Node extends Model
{
    use \October\Rain\Database\Traits\Validation;

    protected $guarded = ['id'];
    /**
     * @var string table name
     */
    public $table = 'niainteractive_academy_nodes';

    /**
     * @var array rules for validation
     */
    public $rules = [];

    public $belongsTo = [
        'course' => [\NiaInteractive\Academy\Models\Course::class],
        'parent' => [\NiaInteractive\Academy\Models\Node::class, 'key' => 'parent_id'],
    ];

    public $hasMany = [
        'children' => [\NiaInteractive\Academy\Models\Node::class, 'key' => 'parent_id'],
        'views' => [\NiaInteractive\Academy\Models\LessonView::class],
    ];

    public $attachMany = [
        'attachments' => ['\System\Models\File'],
    ];

}


