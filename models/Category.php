<?php namespace NiaInteractive\Academy\Models;

use Model;

/**
 * Category Model
 *
 * @link https://docs.octobercms.com/4.x/extend/system/models.html
 */
class Category extends Model
{
    use \October\Rain\Database\Traits\Validation;

    /**
     * @var string table name
     */
    public $table = 'niainteractive_academy_categories';

    /**
     * @var array rules for validation
     */
    public $rules = [];
}
