<?php

namespace Tests;

use App\Models\Subject;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function subject(array $attrs = []): Subject
    {
        return Subject::start($attrs + ['name' => 'Johannes Kepler', 'born_year' => 1571, 'born_month' => 12, 'born_day' => 27]);
    }

    /** "/t/{code}" plus an optional path. */
    protected function at(Subject $s, string $path = ''): string
    {
        return '/t/'.$s->code.$path;
    }
}
