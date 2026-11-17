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

    /**
     * @var string table name
     */
    public $table = 'niainteractive_academy_nodes';

    /**
     * @var array rules for validation
     */
    public $rules = [];
}
