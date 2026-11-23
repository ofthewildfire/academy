<?php namespace NiaInteractive\Academy\Models;

use Model;
use October\Rain\Exception\ValidationException;
use NiaInteractive\Academy\Classes\Users;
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

        if ($this->user_id === '') {
            $this->user_id = null;
        }

        if ($this->organization_id === '') {
            $this->organization_id = null;
        }

        $hasUser = !empty($this->user_id);
        $hasOrg = !empty($this->organization_id);

        if ($hasUser === $hasOrg) {
            throw new ValidationException(['user_id' => 'An enrollment is for a user or an organization, not both and not neither.']);
        }

        if ($hasUser) {
            $query = static::where('course_id', $this->course_id)->where('user_id', $this->user_id);
            $field = 'user_id';
            $message = 'That user is already enrolled in this course.';
        }
        else {
            $query = static::where('course_id', $this->course_id)->where('organization_id', $this->organization_id);
            $field = 'organization_id';
            $message = 'That organization is already enrolled in this course.';
        }

        if ($this->exists) {
            $query->where('id', '!=', $this->id);
        }

        if ($query->exists()) {
            throw new ValidationException([$field => $message]);
        }
    }

    public function getUserIdOptions()
    {
        return Users::options();
    }

    public function getUserLabelAttribute()
    {
        return $this->user_id ? Users::label($this->user_id) : null;
    }
}
