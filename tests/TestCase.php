<?php

namespace Tests;

use App\Models\Subject;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['timeline.editors' => ['editor@example.com']]);
    }

    protected function editor(): User
    {
        return User::firstOrCreate(['email' => 'editor@example.com']);
    }

    protected function subject(array $attrs = []): Subject
    {
        return Subject::create($attrs + ['slug' => 'kepler', 'name' => 'Johannes Kepler', 'basemap' => 'osm', 'born_year' => 1571, 'born_month' => 12, 'born_day' => 27]);
    }
}
