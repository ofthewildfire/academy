<?php namespace NiaInteractive\Academy\Components;

use Cms\Classes\ComponentBase;
use NiaInteractive\Academy\Classes\CatalogBuilder;
use NiaInteractive\Academy\Classes\Users;

/**
 * Catalog Component
 *
 * @link https://docs.octobercms.com/4.x/extend/cms-components.html
 */
class Catalog extends ComponentBase
{
    public function componentDetails()
    {
        return [
            'name' => 'Catalog',
            'description' => 'Lists the public and listed courses grouped by category.',
        ];
    }

    public function defineProperties()
    {
        return [
            'categorySlug' => [
                'title' => 'Category slug',
                'description' => 'Show only this category. Leave empty to show every category.',
                'type' => 'string',
                'default' => '',
            ],
        ];
    }

    public function onRun()
    {

        $this->addCss('/plugins/niainteractive/academy/assets/css/academy.css');

        $slug = $this->property('categorySlug') ?: null;
        $this->page['groups'] = (new CatalogBuilder)->forViewer(Users::currentId(), false, $slug);
//        $this->page['groups'] = (new CatalogBuilder)->forViewer(null, false, $slug);
    }
}
