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

    /**
     * @var string table name
     */
    public $table = 'niainteractive_academy_organizations';

    /**
     * @var array rules for validation
     */
    public $rules = [];
}
