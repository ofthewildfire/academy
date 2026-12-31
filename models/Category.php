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
    use \October\Rain\Database\Traits\Sluggable;

    protected $slugs = ['slug' => 'name'];
    protected $guarded = ['id'];
    /**
     * @var string table name
     */
    public $table = 'niainteractive_academy_categories';

    public $hasMany = [
        'courses' => [\NiaInteractive\Academy\Models\Course::class],
    ];

    /**
     * @var array rules for validation
     */
    public $rules = [
        'slug' => ['unique'],
        'name' => ['required'],
        'code' => ['max:10'],
    ];

    public $attachOne = [
      'category_poster' => ['\System\Models\File']
    ];

    public function getDisplayNameAttribute(): string
    {
        return $this->code !== null && trim($this->code) !== ''
            ? $this->code . ' - ' . $this->name
            : $this->name;
    }
}
