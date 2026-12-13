<?php

namespace App\Console\Commands;

use App\Models\Subject;
use Illuminate\Console\Command;

/** The links are the only way into a timeline, so the server can always list them. */
class ListLinks extends Command
{
    protected $signature = 'timeline:links';

    protected $description = 'List every timeline with its private link';

    public function handle(): int
    {
        $rows = Subject::orderBy('name')->get()->map(fn (Subject $s) => [$s->name, route('subjects.show', $s), $s->updated_at?->toDateString()]);
        $rows->isEmpty() ? $this->line('No timelines yet.') : $this->table(['Name', 'Link', 'Changed'], $rows);

        return self::SUCCESS;
    }
}
