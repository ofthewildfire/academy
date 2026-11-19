<?php namespace NiaInteractive\Academy\Models;

use Model;

/**
 * Course Model
 *
 * @link https://docs.octobercms.com/4.x/extend/system/models.html
 */
class Course extends Model
{
    use \October\Rain\Database\Traits\Validation;
    use \October\Rain\Database\Traits\Sluggable;
//    use NiaInteractive\Academy\Classes\Visibility;

    protected $slugs = ['slug' => 'title'];
    protected $guarded = ['id'];
    /**
     * @var string table name
     */
    public $table = 'niainteractive_academy_courses';

    /**
     * @var array rules for validation
     */
    public $rules = [
        'slug' => ['unique'],
    ];


    public $belongsTo = [
        'category' => [\NiaInteractive\Academy\Models\Category::class],
        'organization' => [\NiaInteractive\Academy\Models\Organization::class],
    ];

    public $hasMany = [
      'nodes' => [\NiaInteractive\Academy\Models\Node::class],
      'enrollments' => [\NiaInteractive\Academy\Models\Enrollment::class]
    ];

    public $attachOne = [
        'course_poster' => ['\System\Models\File']
    ];

}
