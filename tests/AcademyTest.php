<?php namespace NiaInteractive\Academy\Tests;

use PluginTestCase;
use ReflectionClass;
use Throwable;

abstract class AcademyTest extends PluginTestCase
{
    protected function flushModelEventListeners()
    {
        foreach (get_declared_classes() as $class) {
            if ($class == \October\Rain\Database\Pivot::class) {
                continue;
            }

            if (str_starts_with($class, 'Mockery_')) {
                continue;
            }

            $reflectClass = new ReflectionClass($class);
            if (
                !$reflectClass->isInstantiable() ||
                !$reflectClass->isSubclassOf(\October\Rain\Database\Model::class) ||
                $reflectClass->isSubclassOf(\October\Rain\Database\Pivot::class) ||
                $reflectClass->isSubclassOf(\PHPUnit\Framework\MockObject\MockObject::class)
            ) {
                continue;
            }

            try {
                $class::flushEventListeners();
            }
            catch (Throwable $e) {
            }
        }

        try {
            \October\Rain\Database\Model::flushEventListeners();
        }
        catch (Throwable $e) {
        }
    }
}
