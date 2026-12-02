<?php namespace NiaInteractive\Academy\Components;

use Cms\Classes\ComponentBase;
use Cms\Classes\Page;
use NiaInteractive\Academy\Classes\MyCoursesBuilder;
use NiaInteractive\Academy\Classes\Users;

class MyCourses extends ComponentBase
{
    public function componentDetails()
    {
        return [
            'name' => 'My courses',
            'description' => 'Lists the signed-in user\'s courses with progress.',
        ];
    }

    public function defineProperties()
    {
        return [
            'coursePage' => [
                'title' => 'Course page',
                'description' => 'The page that shows one course.',
                'type' => 'dropdown',
                'default' => 'course',
            ],
            'loginPage' => [
                'title' => 'Login page',
                'description' => 'The page where a visitor signs in.',
                'type' => 'dropdown',
                'default' => 'login',
            ],
        ];
    }

    public function getCoursePageOptions()
    {
        return Page::sortBy('baseFileName')->lists('baseFileName', 'baseFileName');
    }

    public function getLoginPageOptions()
    {
        return Page::sortBy('baseFileName')->lists('baseFileName', 'baseFileName');
    }

    public function onRun()
    {

        $this->addCss('/plugins/niainteractive/academy/assets/css/academy.css');
        $userId = Users::currentId();

        $this->page['signedIn'] = $userId !== null;
        $this->page['greetingName'] = Users::currentName();
        $this->page['items'] = (new MyCoursesBuilder)->forUser($userId);
        $this->page['coursePage'] = $this->property('coursePage');
        $this->page['loginPage'] = $this->property('loginPage');
    }
}
