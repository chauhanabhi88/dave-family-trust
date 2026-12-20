<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Whether the first application of this PHP process has been created.
     */
    protected static bool $firstAppBooted = false;

    /**
     * Module `files` such as Core's composers.php are loaded once per PHP process, so only the
     * first application instance gets the view composers. Register them on every later one,
     * otherwise backend pages fail to render in the second and later tests.
     */
    protected function setUp(): void
    {
        parent::setUp();

        if (static::$firstAppBooted) {
            require base_path('Modules/Core/composers.php');
        }

        static::$firstAppBooted = true;
    }
}
