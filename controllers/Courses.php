<?php namespace NiaInteractive\Academy\Controllers;

use BackendMenu;
use Backend\Classes\Controller;

/**
 * Courses Backend Controller
 *
 * @link https://docs.octobercms.com/4.x/extend/system/controllers.html
 */
class Courses extends Controller
{
    public $implement = [
        \Backend\Behaviors\FormController::class,
        \Backend\Behaviors\ListController::class,
        \Backend\Behaviors\RelationController::class
    ];

    /**
     * @var string formConfig file
     */
    public $formConfig = 'config_form.yaml';

    /**
     * @var string listConfig file
     */
    public $listConfig = 'config_list.yaml';
    public $relationConfig = 'config_relation.yaml';
    /**
     * @var array required permissions
     */
    public $requiredPermissions = ['niainteractive.academy.courses'];

    /**
     * __construct the controller
     */
    public function __construct()
    {
        parent::__construct();

        BackendMenu::setContext('NiaInteractive.Academy', 'academy', 'courses');
    }

    public function relationExtendManageFormWidget($widget, $field, $model)
    {
        if ($field !== 'nodes') {
            return;
        }

        $widget->model->course_id = $model->id;
    }
}
