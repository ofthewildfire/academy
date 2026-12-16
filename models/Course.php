<?php namespace NiaInteractive\Academy\Models;

use Html;
use Model;
use NiaInteractive\Academy\Classes\Visibility;
use October\Rain\Exception\ValidationException;
use October\Rain\Exception\ApplicationException;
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
        'title' => ['required', 'string', 'max:255'],
        'category_id' => ['required', 'integer', 'exists:niainteractive_academy_categories,id'],
        'brief' => ['nullable', 'string', 'max:300'],
        'description' => ['nullable', 'string'],
        'sort_order' => ['sometimes', 'required', 'integer'],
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
        if ($this->isDirty('description') && $this->description !== null) {
            $this->description = Html::clean($this->description);
        }

        if ($this->visibility !== null && !in_array($this->visibility, Visibility::all(), true)) {
            throw new ValidationException(['visibility' => 'Choose public, listed or private.']);
        }
    }

    public function beforeDelete()
    {
        $hasEnrollment = Enrollment::where('course_id', $this->id)->exists();

        $nodeIds = Node::where('course_id', $this->id)->pluck('id');
        $hasViews = LessonView::whereIn('node_id', $nodeIds)->exists();

        if ($hasEnrollment || $hasViews) {
            throw new ApplicationException('This course has enrollments or lesson views, so it cannot be deleted. Switch Active off to archive it instead.');
        }
    }

    public function getVisibilityOptions()
    {
        return [
            Visibility::PUBLIC => 'Public: in the catalog, readable by anyone',
            Visibility::LISTED => 'Listed: in the catalog, enrollment needed to read',
            Visibility::PRIVATE => 'Private: hidden, enrolled people only',
            Visibility::SIGNEDIN => 'Signed in: in the catalog for signed-in people only, enrollment needed to read',
        ];
    }

}
