<?php namespace NiaInteractive\Academy\Components;

use NiaInteractive\Academy\Classes\FacilitatorCourseManager;
use October\Rain\Exception\ApplicationException;
use NiaInteractive\Academy\Models\Category;
use Cms\Classes\ComponentBase;
use NiaInteractive\Academy\Classes\FacilitatorDashboardBuilder;
use NiaInteractive\Academy\Classes\Users;
use NiaInteractive\Academy\Classes\Pages;

class FacilitatorDashboard extends ComponentBase
{
    public function componentDetails()
    {
        return [
            'name' => 'Facilitator dashboard',
            'description' => 'Manage organization courses.',
        ];
    }

    public function onRun()
    {
        $this->addCss('/plugins/niainteractive/academy/assets/css/academy.css');

        $userId = Users::currentId();
        $items = (new FacilitatorDashboardBuilder)->forUser($userId);

        $this->page['signedIn'] = $userId !== null;
        $this->page['canManage'] = !empty($items);
        $this->page['greetingName'] = Users::currentName();
        $this->page['items'] = $items;
        $this->page['loginPage'] = Pages::name('login_page');
        $this->page['coursePage'] = Pages::name('course_page');
        $this->page['categories'] = $this->page['canManage']
            ? Category::orderBy('name')->get()
            : [];
        $this->page['courseManagementPage'] = Pages::name('course_management_page');
    }

    public function onCreateCourse()
    {
        $userId = Users::currentId();

        if ($userId === null) {
            throw new ApplicationException('Please sign in.');
        }

        (new FacilitatorCourseManager)->create(
            $userId,
            post('organization_id'),
            [
                'title' => post('title'),
                'category_id' => post('category_id'),
                'brief' => post('brief'),
                'description' => post('description'),
            ]
        );

        return redirect()->refresh();
    }

    public function onUpdateCourse()
    {
        $userId = Users::currentId();

        if ($userId === null) {
            throw new ApplicationException('Please sign in.');
        }

        (new FacilitatorCourseManager)->update(
            $userId,
            post('course_id'),
            [
                'title' => post('title'),
                'category_id' => post('category_id'),
                'brief' => post('brief'),
                'description' => post('description'),
            ]
        );

        return redirect()->refresh();
    }


}
