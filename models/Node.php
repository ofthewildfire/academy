<?php namespace NiaInteractive\Academy\Models;

use Model;
use October\Rain\Exception\ValidationException;
use NiaInteractive\Academy\Classes\NodeType;
use NiaInteractive\Academy\Classes\Visibility;
use October\Rain\Exception\ApplicationException;
/**
 * Node Model
 *
 * @link https://docs.octobercms.com/4.x/extend/system/models.html
 */
class Node extends Model
{
    use \October\Rain\Database\Traits\Validation;
    use \October\Rain\Database\Traits\Sluggable;

    protected $slugs = ['slug' => 'title'];
    protected $guarded = ['id'];
    /**
     * @var string table name
     */
    public $table = 'niainteractive_academy_nodes';

    /**
     * @var array rules for validation
     */
    public $rules = [
        'title' => ['required'],
        'type' => ['required'],
        'slug' => ['unique'],
    ];

    public $belongsTo = [
        'course' => [\NiaInteractive\Academy\Models\Course::class],
        'parent' => [\NiaInteractive\Academy\Models\Node::class, 'key' => 'parent_id'],
    ];

    public $hasMany = [
        'children' => [\NiaInteractive\Academy\Models\Node::class, 'key' => 'parent_id'],
        'views' => [\NiaInteractive\Academy\Models\LessonView::class],
    ];

    public $attachMany = [
        'attachments' => ['\System\Models\File'],
    ];

    public function beforeSave()
    {
        if (!in_array($this->type, NodeType::all(), true)) {
            throw new ValidationException(['type' => 'The type must be a section or a lesson.']);
        }

        if ($this->visibility === '') {
            $this->visibility = null;
        }

        if ($this->visibility !== null && !in_array($this->visibility, Visibility::all(), true)) {
            throw new ValidationException(['visibility' => 'Choose public, listed or private, or leave it empty to use the course setting.']);
        }

        if ($this->parent_id) {
            if ($this->type === NodeType::SECTION) {
                throw new ValidationException(['parent_id' => 'A section cannot be placed inside another section.']);
            }

            $parent = static::find($this->parent_id);

            if (!$parent) {
                throw new ValidationException(['parent_id' => 'That parent does not exist.']);
            }

            if ($parent->type !== NodeType::SECTION) {
                throw new ValidationException(['parent_id' => 'A lesson can only be placed inside a section.']);
            }

            if (!$this->course_id) {
                $this->course_id = $parent->course_id;
            }
            elseif ((int) $this->course_id !== (int) $parent->course_id) {
                throw new ValidationException(['course_id' => 'A lesson must belong to the same course as its section.']);
            }
        }
        elseif (!$this->course_id) {
            throw new ValidationException(['course_id' => 'Choose a course.']);
        }

        if ($this->exists && $this->isDirty('course_id')) {
            throw new ValidationException(['course_id' => 'A node cannot be moved to another course.']);
        }
    }
    public function scopeSections($query)
    {
        return $query->where('type', NodeType::SECTION);
    }

    public function scopeSectionsForCourse($query, $courseId)
    {
        return $query->sections()
            ->where('course_id', $courseId);
    }

    public function scopeSectionsForCurrentCourse($query, $model)
    {
        return $query->sectionsForCourse($model->course_id);
    }

    public function getSelectLabelAttribute()
    {
        $course = $this->course ? $this->course->title : 'No course';

        return $course . ': ' . $this->title;
    }

    public function getTypeOptions()
    {
        return [
            NodeType::LESSON => 'Lesson',
            NodeType::SECTION => 'Section (groups lessons)',
        ];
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

    public function beforeDelete()
    {
        $nodeIds = [$this->id];

        if ($this->type === NodeType::SECTION) {
            $nodeIds = static::where('parent_id', $this->id)->pluck('id')->all();
        }

        if (LessonView::whereIn('node_id', $nodeIds)->exists()) {
            throw new ApplicationException('Learners have viewed this content, so it cannot be deleted. Switch Active off to archive it instead.');
        }
    }
}


