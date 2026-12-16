<?php namespace NiaInteractive\Academy\Models;

use Cms\Classes\Page;
use Model;

class Settings extends Model
{
    public $implement = [\System\Behaviors\SettingsModel::class];

    public $settingsCode = 'niainteractive_academy_settings';

    public $settingsFields = 'fields.yaml';

    public function getCatalogPageOptions()
    {
        return $this->pageOptions();
    }

    public function getCategoryPageOptions()
    {
        return $this->pageOptions();
    }

    public function getCoursePageOptions()
    {
        return $this->pageOptions();
    }

    public function getLessonPageOptions()
    {
        return $this->pageOptions();
    }

    public function getMyCoursesPageOptions()
    {
        return $this->pageOptions();
    }

    public function getLoginPageOptions()
    {
        return $this->pageOptions();
    }

    protected function pageOptions()
    {
        return Page::sortBy('baseFileName')->lists('baseFileName', 'baseFileName');
    }

    public function getFacilitatorDashboardPageOptions()
    {
        return $this->pageOptions();
    }

    public function getCourseManagementPageOptions()
    {
        return $this->pageOptions();
    }
}
