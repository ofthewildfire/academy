<?php namespace NiaInteractive\Academy\Components;


use NiaInteractive\Academy\Classes\Visibility;
use NiaInteractive\Academy\Classes\FacilitatorCourseManager;
use October\Rain\Exception\ApplicationException;
use Cms\Classes\ComponentBase;
use NiaInteractive\Academy\Classes\AccessResolver;
use NiaInteractive\Academy\Classes\AccessLevel;
use NiaInteractive\Academy\Classes\Users;
use NiaInteractive\Academy\Classes\Pages;
use NiaInteractive\Academy\Models\Course;
use NiaInteractive\Academy\Models\Category;
use NiaInteractive\Academy\Classes\CourseOutline;


class FacilitatorCourseEditor extends ComponentBase
{
    public function componentDetails()
    {
        return [
            'name' => 'Facilitator course editor',
            'description' => 'Manage an individual organization course.',
        ];
    }

    public function onRun()
    {
        $this->addCss('/plugins/niainteractive/academy/assets/css/academy.css');

        $userId = Users::currentId();

        $course = Course::where('slug', $this->param('slug'))->first();

        $canManage = $userId !== null
            && $course !== null
            && (new AccessResolver)->courseLevel(
                $course, $userId, false
            ) === AccessLevel::EDIT;

        $this->page['signedIn'] = $userId !== null;
        $this->page['canManage'] = $canManage;
        $this->page['course'] = $canManage ? $course : null;
        $this->page['categories'] = $canManage
            ? Category::orderBy('name')->get()
            : [];

        $this->page['curriculum'] = $canManage
            ? (new CourseOutline($course))->curriculum()
            : collect();

        $this->page['loginPage'] = Pages::name('login_page');
        $this->page['dashboardPage'] = Pages::name('facilitator_dashboard_page');
        $this->page['coursePage'] = Pages::name('course_page');
        $this->page['visibilityOptions'] = Visibility::all();
    }

    protected function resolveCourseForAction($userId): Course
    {
        if ($userId === null) {
            throw new ApplicationException('Please sign in.');
        }

        $course = Course::where('slug', $this->param('slug'))->first();

        if (!$course) {
            throw new ApplicationException('You cannot manage this course.');
        }

        return $course;
    }

    public function onUpdateCourse()
    {
        $userId = Users::currentId();
        $course = $this->resolveCourseForAction($userId);

        (new FacilitatorCourseManager)->update(
            $userId,
            $course->id,
            [
                'title' => post('title'),
                'category_id' => post('category_id'),
                'brief' => post('brief'),
                'description' => post('description'),
            ]
        );

        return redirect()->refresh();
    }

    public function onChangeVisibility()
    {
        $userId = Users::currentId();
        $course = $this->resolveCourseForAction($userId);

        (new FacilitatorCourseManager)->changeVisibility(
            $userId,
            $course->id,
            post('visibility')
        );

        return redirect()->refresh();
    }

    public function onArchiveCourse()
    {
        $userId = Users::currentId();
        $course = $this->resolveCourseForAction($userId);

        (new FacilitatorCourseManager)->archive($userId, $course->id);

        return redirect()->refresh();
    }

    public function onRestoreCourse()
    {
        $userId = Users::currentId();
        $course = $this->resolveCourseForAction($userId);

        (new FacilitatorCourseManager)->restore($userId, $course->id);

        return redirect()->refresh();
    }

    public function onCreateNode()
    {
        $userId = Users::currentId();
        $course = $this->resolveCourseForAction($userId);

        (new FacilitatorCourseManager)->createNode(
            $userId,
            $course->id,
            [
                'title' => post('title'),
                'type' => post('type'),
                'parent_id' => post('parent_id'),
            ]
        );

        return redirect()->refresh();
    }
    public function onUpdateNode()
    {
        $userId = Users::currentId();
        $course = $this->resolveCourseForAction($userId);

        $data = post();
        $fields = array_intersect_key(
            $data,
            array_flip(['title', 'brief', 'content'])
        );

        (new FacilitatorCourseManager)->updateNode(
            $userId,
            $course->id,
            post('node_id'),
            $fields
        );

        return redirect()->refresh();
    }

    public function onArchiveNode()
    {
        $userId = Users::currentId();
        $course = $this->resolveCourseForAction($userId);

        (new FacilitatorCourseManager)->archiveNode(
            $userId,
            $course->id,
            post('node_id')
        );

        return redirect()->refresh();
    }

    public function onRestoreNode()
    {
        $userId = Users::currentId();
        $course = $this->resolveCourseForAction($userId);

        (new FacilitatorCourseManager)->restoreNode(
            $userId,
            $course->id,
            post('node_id')
        );

        return redirect()->refresh();
    }

    public function onMoveNode()
    {
        $userId = Users::currentId();
        $course = $this->resolveCourseForAction($userId);

        (new FacilitatorCourseManager)->moveNode(
            $userId,
            $course->id,
            post('node_id'),
            post('direction')
        );

        return redirect()->refresh();
    }
}
