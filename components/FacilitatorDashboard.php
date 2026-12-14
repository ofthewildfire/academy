<?php namespace NiaInteractive\Academy\Components;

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
    }
}
