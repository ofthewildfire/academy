<?php namespace NiaInteractive\Academy\Components;

use Cms\Classes\ComponentBase;
use Cms\Classes\Page;
use NiaInteractive\Academy\Classes\CourseViewer;
use NiaInteractive\Academy\Classes\AccessLevel;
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
            'coursePage' => [
                'title' => 'Course page',
                'description' => 'The page that shows one course.',
                'type' => 'dropdown',
                'default' => 'course',
            ],
            'lessonPage' => [
                'title' => 'Lesson page',
                'description' => 'The page that shows one lesson.',
                'type' => 'dropdown',
                'default' => 'lesson',
            ],
        ];
    }

    public function getCoursePageOptions()
    {
        return Page::sortBy('baseFileName')->lists('baseFileName', 'baseFileName');
    }

    public function getLessonPageOptions()
    {
        return Page::sortBy('baseFileName')->lists('baseFileName', 'baseFileName');
    }
    public function onRun()
    {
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

        $this->page['progress'] = (new ProgressTracker)->summary($userId, $page['tree']);
        $this->page['signedIn'] = $userId !== null;
        $this->page->title = $page['lesson']->title . ' | ' . $page['course']->title;
        $this->page['course'] = $page['course'];
        $this->page['lesson'] = $page['lesson'];
        $this->page['level'] = $page['level'];
        $this->page['tree'] = $page['tree'];
        $this->page['previous'] = $page['previous'];
        $this->page['next'] = $page['next'];
        $this->page['coursePage'] = $this->property('coursePage');
        $this->page['lessonPage'] = $this->property('lessonPage');
    }

}
