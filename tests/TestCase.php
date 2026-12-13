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

    /** A reference as it used to be typed ("Caspar, 50."): a work in the subject's list, plus its page. */
    protected function cites(Subject $s, string $text, ?string $full = null): array
    {
        [$short, $locator] = \App\Models\Source::split($text);

        return ['source_id' => \App\Models\Source::findOrAdd($s, $short, $full)->id, 'source_locator' => $locator];
    }

    /** "/t/{code}" plus an optional path. */
    protected function at(Subject $s, string $path = ''): string
    {
        return '/t/'.$s->code.$path;
    }
}
