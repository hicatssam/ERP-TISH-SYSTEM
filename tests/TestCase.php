<?php

namespace Tests;

use App\Support\InstalledTables;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        // Every test has its own database, so what the last one found installed says nothing here.
        InstalledTables::forget();

        parent::setUp();
    }
}
