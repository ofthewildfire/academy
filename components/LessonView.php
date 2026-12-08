<?php namespace NiaInteractive\Academy\Components;

use Cms\Classes\ComponentBase;
use NiaInteractive\Academy\Classes\AccessLevel;
use NiaInteractive\Academy\Classes\CourseViewer;
use NiaInteractive\Academy\Classes\Pages;
use NiaInteractive\Academy\Classes\ProgressTracker;
use NiaInteractive\Academy\Classes\Users;

class LessonView extends ComponentBase
{
    public function componentDetails()
    {
        return [
            'name' => 'Lesson view',
            'description' => 'Shows one lesson with the course outline beside it.',
        ];
    }

    public function defineProperties()
    {
        return [
            'slug' => [
                'title' => 'Course slug',
                'description' => 'The course the lesson belongs to.',
                'type' => 'string',
                'default' => '{{ :slug }}',
            ],
            'lesson' => [
                'title' => 'Lesson slug',
                'description' => 'The lesson to show.',
                'type' => 'string',
                'default' => '{{ :lesson }}',
            ],
            'mode' => [
                'title' => 'Display mode',
                'description' => 'Fullscreen covers the whole window. Container fills the space the page gives it.',
                'type' => 'dropdown',
                'default' => 'fullscreen',
                'options' => [
                    'fullscreen' => 'Fullscreen',
                    'container' => 'Fill the container',
                ],
            ],
        ];
    }

    public function onRun()
    {
        $this->addCss('/plugins/niainteractive/academy/assets/css/academy.css');

        $userId = Users::currentId();

        $page = (new CourseViewer)->lesson(
            (string) $this->property('slug'),
            (string) $this->property('lesson'),
            $userId,
            false
        );

        if (!$page) {
            $this->setStatusCode(404);

            return $this->controller->run('404');
        }

        if ($page['level'] === AccessLevel::READ) {
            (new ProgressTracker)->markViewed($userId, $page['lesson']);
        }

        $this->page->title = $page['lesson']->title . ' | ' . $page['course']->title;
        $this->page['course'] = $page['course'];
        $this->page['lesson'] = $page['lesson'];
        $this->page['level'] = $page['level'];
        $this->page['tree'] = $page['tree'];
        $this->page['previous'] = $page['previous'];
        $this->page['next'] = $page['next'];
        $this->page['progress'] = (new ProgressTracker)->summary($userId, $page['tree']);
        $this->page['signedIn'] = $userId !== null;
        $this->page['avatarPath'] = Users::currentAvatarPath();
        $this->page['mode'] = $this->property('mode') === 'container' ? 'container' : 'fullscreen';
        $this->page['coursePage'] = Pages::name('course_page');
        $this->page['lessonPage'] = Pages::name('lesson_page');
        $this->page['myCoursesPage'] = Pages::name('my_courses_page');
        $this->page['loginPage'] = Pages::name('login_page');
    }
}
