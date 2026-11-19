<?php namespace NiaInteractive\Academy\Models;

use Model;
use NiaInteractive\Academy\Classes\MemberRole;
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
    public $rules = [];

    public $belongsTo = [
      'organization' => [\NiaInteractive\Academy\Models\Organization::class]
    ];
}
