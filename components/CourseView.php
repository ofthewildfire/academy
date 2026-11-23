<?php namespace NiaInteractive\Academy\Components;

use Cms\Classes\ComponentBase;
use NiaInteractive\Academy\Classes\CourseViewer;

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
        ];
    }

    public function onRun()
    {
        $page = (new CourseViewer)->forSlug((string) $this->property('slug'), null, false);

        if (!$page) {
            $this->setStatusCode(404);

            return $this->controller->run('404');
        }

        $this->page->title = $page['course']->title;
        $this->page['course'] = $page['course'];
        $this->page['level'] = $page['level'];
        $this->page['tree'] = $page['tree'];
    }
}
