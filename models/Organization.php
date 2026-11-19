<?php namespace NiaInteractive\Academy\Models;

use Model;

/**
 * Organization Model
 *
 * @link https://docs.octobercms.com/4.x/extend/system/models.html
 */
class Organization extends Model
{
    use \October\Rain\Database\Traits\Validation;
    use \October\Rain\Database\Traits\Sluggable;

    protected $slugs = ['slug' => 'name'];
    protected $guarded = ['id'];
    /**
     * @var string table name
     */
    public $table = 'niainteractive_academy_organizations';

    /**
     * @var array rules for validation
     */
    public $rules = [
        'slug' => ['unique']
    ];

    public $hasMany = [
        'courses' => [\NiaInteractive\Academy\Models\Course::class],
        'members' => [\NiaInteractive\Academy\Models\OrganizationMember::class],
        'enrollments' => [\NiaInteractive\Academy\Models\Enrollment::class]
    ];
}
