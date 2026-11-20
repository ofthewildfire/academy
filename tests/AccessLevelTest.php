<?php namespace NiaInteractive\Academy\Tests;
use NiaInteractive\Academy\Classes\AccessLevel;

//use PluginTestCase;
require_once __DIR__ . '/AcademyTest.php';
/**
 * AccessLevelTest Test
 */
class AccessLevelTest extends AcademyTest
{
    /**
     * test_example is a basic test
     */
//    public function test_example()
//    {
//        $this->assertTrue(true);
//    }

// This test never touches the database, so skip building one.
    protected $autoMigrate = false;

    public function testAllValuesInOrder()
    {
        $this->assertEquals(['hidden', 'card', 'read', 'edit'], AccessLevel::all());
    }
}
