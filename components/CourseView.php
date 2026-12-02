<?php namespace NiaInteractive\Academy\Components;

use Cms\Classes\ComponentBase;
use Cms\Classes\Page;
use NiaInteractive\Academy\Classes\AccessLevel;
use NiaInteractive\Academy\Classes\CourseViewer;
use NiaInteractive\Academy\Classes\ProgressTracker;
use NiaInteractive\Academy\Classes\Users;

class CourseView extends ComponentBase
{
    public function componentDetails()
    {
        return [
            'name' => 'Course view',
            'description' => 'Shows one course with its outline.',
        ];
    }

    public function defineProperties()
    {
        return [
            'slug' => [
                'title' => 'Course slug',
                'description' => 'The course to show.',
                'type' => 'string',
                'default' => '{{ :slug }}',
            ],
            'lessonPage' => [
                'title' => 'Lesson page',
                'description' => 'The page that shows one lesson.',
                'type' => 'dropdown',
                'default' => 'lesson',
            ],
            'loginPage' => [
                'title' => 'Login page',
                'description' => 'The page where a visitor signs in.',
                'type' => 'dropdown',
                'default' => 'login',
            ],
        ];
    }

    public function getLessonPageOptions()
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

        $page = (new CourseViewer)->forSlug((string) $this->property('slug'), $userId, false);

        if (!$page) {
            $this->setStatusCode(404);

            return $this->controller->run('404');
        }

        $this->page->title = $page['course']->title;
        $this->page['course'] = $page['course'];
        $this->page['level'] = $page['level'];
        $this->page['tree'] = $page['tree'];
        $this->page['progress'] = (new ProgressTracker)->summary($userId, $page['tree']);
        $this->page['signedIn'] = $userId !== null;
        $this->page['firstLesson'] = $this->firstLesson($page['tree']);
        $this->page['lessonPage'] = $this->property('lessonPage');
        $this->page['loginPage'] = $this->property('loginPage');
    }

    protected function firstLesson(array $tree)
    {
        foreach ($tree as $entry) {
            $lessons = $entry['type'] === 'section' ? $entry['lessons'] : [$entry];

            foreach ($lessons as $lesson) {
                if ($lesson['level'] === AccessLevel::READ || $lesson['level'] === AccessLevel::EDIT) {
                    return $lesson['node'];
                }
            }
        }

        return null;
    }
}
