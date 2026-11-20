<?php namespace NiaInteractive\Academy\Tests;

use NiaInteractive\Academy\Models\Category;
use October\Rain\Database\ModelException;

require_once __DIR__ . '/AcademyTest.php';

class CategoryTest extends AcademyTest
{
    public function testSlugIsGenerated()
    {
        $category = Category::create(['name' => 'Tests']);

        $this->assertEquals('tests', $category->slug);
    }

    public function testDuplicateNameGetsASuffix()
    {
        $first = Category::create(['name' => 'Dup']);
        $second = Category::create(['name' => 'Dup']);

        $this->assertEquals('dup', $first->slug);
        $this->assertEquals('dup-2', $second->slug);
    }

    public function testChangingTheNameKeepsTheSlug()
    {
        $category = Category::create(['name' => 'Original']);
        $category->name = 'Renamed';
        $category->save();
        $this->assertEquals('original', $category->fresh()->slug);
    }

    public function testTakenSlugIsRefused()
    {
        $first = Category::create(['name' => 'Dup']);
        $second = Category::create(['name' => 'Dup']);
        $second->slug = $first->slug;
        $this->expectException(ModelException::class);

        $second->save();
    }
}
