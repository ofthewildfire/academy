<?php namespace NiaInteractive\Academy\Components;

use Cms\Classes\ComponentBase;
use Cms\Classes\Page;
use NiaInteractive\Academy\Classes\CourseViewer;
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
        ];
    }

    public function getLessonPageOptions()
    {
        return Page::sortBy('baseFileName')->lists('baseFileName', 'baseFileName');
    }

    public function onRun()
    {
        $page = (new CourseViewer)->forSlug((string) $this->property('slug'), Users::currentId(), false);
//        $page = (new CourseViewer)->forSlug((string) $this->property('slug'), null, false);

        if (!$page) {
            $this->setStatusCode(404);

            return $this->controller->run('404');
        }

        $this->page->title = $page['course']->title;
        $this->page['course'] = $page['course'];
        $this->page['level'] = $page['level'];
        $this->page['tree'] = $page['tree'];
        $this->page['lessonPage'] = $this->property('lessonPage');
    }
}
