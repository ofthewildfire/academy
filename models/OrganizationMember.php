<?php namespace NiaInteractive\Academy\Models;

use Model;
use NiaInteractive\Academy\Classes\Users;
use NiaInteractive\Academy\Classes\MemberRole;
use October\Rain\Exception\ValidationException;

/**
 * OrganizationMember Model
 *
 * @link https://docs.octobercms.com/4.x/extend/system/models.html
 */
class OrganizationMember extends Model
{
    use \October\Rain\Database\Traits\Validation;

    protected $guarded = ['id'];
    /**
     * @var string table name
     */
    public $table = 'niainteractive_academy_organization_members';

    /**
     * @var array rules for validation
     */
    public $rules = [
        'organization_id' => ['required', 'integer'],
        'user_id' => ['required', 'integer'],
        'role' => ['required', 'in:member,admin']
    ];

    public  $attributes = [
        'role' => MemberRole::MEMBER,
    ];
    public $belongsTo = [
      'organization' => [\NiaInteractive\Academy\Models\Organization::class],
    ];

    public function beforeSave()
    {

        if (!Users::exists($this->user_id)) {
            throw new ValidationException([
                'user_id' => 'The selected user does not exist.',
            ]);
        }

        $query = self::where('organization_id', $this->organization_id)
            ->where('user_id', $this->user_id);

        if ($this->exists) {
            $query->where('id', '!=', $this->id);
        }

        if ($query->exists()) {
            throw new ValidationException([
                'user_id' => 'This user is already a member of this organization.',
            ]);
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
