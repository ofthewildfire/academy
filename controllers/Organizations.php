<?php namespace NiaInteractive\Academy\Controllers;

use BackendMenu;
use Backend\Classes\Controller;

/**
 * Organizations Backend Controller
 *
 * @link https://docs.octobercms.com/4.x/extend/system/controllers.html
 */
class Organizations extends Controller
{

    public $relationConfig = 'config_relation.yaml';
    public $implement = [
        \Backend\Behaviors\FormController::class,
        \Backend\Behaviors\ListController::class,
        \Backend\Behaviors\RelationController::class,
    ];

    /**
     * @var string formConfig file
     */
    public $formConfig = 'config_form.yaml';

    /**
     * @var string listConfig file
     */
    public $listConfig = 'config_list.yaml';

    /**
     * @var array required permissions
     */
    public $requiredPermissions = ['niainteractive.academy.organizations'];

    /**
     * __construct the controller
     */
    public function __construct()
    {
        parent::__construct();

        BackendMenu::setContext('NiaInteractive.Academy', 'academy', 'organizations');
    }
}
