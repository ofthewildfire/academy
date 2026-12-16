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
}
