<?php namespace NiaInteractive\Academy;

use Backend;
use System\Classes\PluginBase;

/**
 * Plugin Information File
 *
 * @link https://docs.octobercms.com/4.x/extend/system/plugins.html
 */
class Plugin extends PluginBase
{

    public $require = ['RainLab.User'];
    /**
     * pluginDetails about this plugin.
     */
    public function pluginDetails()
    {
        return [
            'name' => 'Academy',
            'description' => 'No description provided yet...',
            'author' => 'NiaInteractive',
            'icon' => 'icon-leaf'
        ];
    }

    /**
     * register method, called when the plugin is first registered.
     */
    public function register()
    {
        //
    }

    /**
     * boot method, called right before the request route.
     */
    public function boot()
    {
        //
    }

    /**
     * registerComponents used by the frontend.
     */
    public function registerComponents()
    {
        return [
            \NiaInteractive\Academy\Components\Catalog::class => 'catalog',
            \NiaInteractive\Academy\Components\CourseView::class => 'courseView',
            \NiaInteractive\Academy\Components\LessonView::class => 'lessonView',
            \NiaInteractive\Academy\Components\MyCourses::class => 'myCourses',
            \NiaInteractive\Academy\Components\FacilitatorDashboard::class => 'facilitatorDashboard',
            \NiaInteractive\Academy\Components\FacilitatorCourseEditor::class => 'facilitatorCourseEditor',

        ]; // Remove this line to activate

//        return [
//            'NiaInteractive\Academy\Components\MyComponent' => 'myComponent',
//        ];
    }

    /**
     * registerPermissions used by the backend.
     */
    public function registerPermissions()
    {
//        return []; // Remove this line to activate

        return [
            'niainteractive.academy.some_permission' => [
                'tab' => 'Academy',
                'label' => 'Some permission'
            ],
        ];
    }

    /**
     * registerNavigation used by the backend.
     */
    public function registerNavigation()
    {
        return [
            'academy' => [
                'label' => 'Academy',
                'url' => Backend::url('niainteractive/academy/Organizations'),
                'icon' => 'icon-leaf',
                'permissions' => ['niainteractive.academy.*'],
                'order' => 500,
                'sideMenu' => [
                    'content' => [
                        'label' => 'Content',
                        'itemType' => 'section',
                    ],
                    'categories' => [
                        'label' => 'Categories',
                        'icon' => 'icon-folder',
                        'url' => Backend::url('niainteractive/academy/categories'),
                        'permissions' => ['niainteractive.academy.*'],
                    ],
                    'courses' => [
                        'label' => 'Courses',
                        'icon' => 'icon-book',
                        'url' => Backend::url('niainteractive/academy/courses'),
                        'permissions' => ['niainteractive.academy.*'],
                    ],
                    'lessons' => [
                        'label' => 'Lessons',
                        'icon' => 'icon-list',
                        'url' => Backend::url('niainteractive/academy/nodes'),
                        'permissions' => ['niainteractive.academy.*'],
                    ],

                    'people' => [
                        'label' => 'People',
                        'itemType' => 'section',
                    ],
                    'organizations' => [
                        'label' => 'Organizations',
                        'icon' => 'icon-users',
                        'url' => Backend::url('niainteractive/academy/organizations'),
                        'permissions' => ['niainteractive.academy.*'],
                    ],
                    'enrollments' => [
                        'label' => 'Enrollments',
                        'icon' => 'icon-graduation-cap',
                        'url' => Backend::url('niainteractive/academy/enrollments'),
                        'permissions' => ['niainteractive.academy.*'],
                    ],

                    'divider' => ['itemType' => 'ruler'],
                ],
            ],
        ];
    }

    public function registerSettings()
    {
        return [
            'settings' => [
                'label' => 'Academy pages',
                'description' => 'Choose which pages the Academy links to.',
                'category' => 'Academy',
                'icon' => 'icon-sitemap',
                'class' => \NiaInteractive\Academy\Models\Settings::class,
                'order' => 500,
            ],
        ];
    }
}
