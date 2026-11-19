<?php namespace NiaInteractive\Academy\Models;

use Model;
use October\Rain\Exception\ValidationException;

/**
 * Enrollment Model
 *
 * @link https://docs.octobercms.com/4.x/extend/system/models.html
 */
class Enrollment extends Model
{
    use \October\Rain\Database\Traits\Validation;
    protected $guarded = ['id'];
    /**
     * @var string table name
     */
    public $table = 'niainteractive_academy_enrollments';

    /**
     * @var array rules for validation
     */
    public $rules = [];

    public $belongsTo = [
      'course' => [\NiaInteractive\Academy\Models\Course::class],
      'organization' => [\NiaInteractive\Academy\Models\Organization::class]
    ];


    public function beforeSave()
    {
        $hasUser = !empty($this->user_id);
        $hasOrg = !empty($this->organization_id);

        if ($hasUser === $hasOrg) {
            throw new ValidationException(['user_id' => 'An enrollment is for a user or an organization, not both and not neither.']);
        }
    }
}
