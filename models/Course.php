<?php namespace NiaInteractive\Academy\Models;

use Model;
use NiaInteractive\Academy\Classes\Visibility;
use October\Rain\Exception\ValidationException;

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
        'title' => ['required'],
        'category_id' => ['required'],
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

    public function beforeSave()
    {
        if ($this->visibility !== null && !in_array($this->visibility, Visibility::all(), true)) {
            throw new ValidationException(['visibility' => 'Choose public, listed or private.']);
        }
    }

    public function getVisibilityOptions()
    {
        return [
            Visibility::PUBLIC => 'Public: in the catalog, readable by anyone',
            Visibility::LISTED => 'Listed: in the catalog, enrollment needed to read',
            Visibility::PRIVATE => 'Private: hidden, enrolled people only',
        ];
    }

}
