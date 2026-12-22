<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The pages load the compiled CSS/JS through Vite, which is not built when tests run
        $this->withoutVite();
    }
}
