<?php

namespace App\Models;

/** Every addition, edit and deletion of an entry goes into Change, so the History page can undo it. Suggestions don't count until confirmed. */
trait Recorded
{
    protected static function bootRecorded(): void
    {
        static::created(function (Entry $e) {
            if (! $e->suggested) {
                $e->record('created');
            }
        });
        static::updated(function (Entry $e) {
            if ($e->suggested) {
                return;
            }
            if ($e->wasChanged('suggested')) { // a suggestion confirmed: from here on it counts as added
                $e->record('created');

                return;
            }
            $fields = array_values(array_diff(array_keys($e->getChanges()), Change::QUIET));
            if ($fields) {
                $e->record('updated', $fields, array_combine($fields, array_map(fn ($f) => $e->getRawOriginal($f), $fields)));
            }
        });
        // Before the delete, while its pictures and extracts are still there.
        static::deleting(function (Entry $e) {
            if ($e->suggested) {
                return;
            }
            $e->record('deleted', null, [
                'attributes' => $e->getRawOriginal(),
                'images' => method_exists($e, 'images') ? $e->images()->get()->map->getAttributes()->all() : [],
                'extracts' => method_exists($e, 'extracts') ? $e->extracts()->get()->map->getAttributes()->all() : [],
                'letters' => method_exists($e, 'letters') ? $e->letters()->withoutGlobalScopes()->pluck('id')->all() : [],
                'parts' => method_exists($e, 'parts') ? $e->parts()->get()->map->getAttributes()->all() : [],
            ]);
        });
    }

    public function record(string $action, ?array $fields = null, ?array $before = null): void
    {
        if (Change::$paused) {
            return;
        }
        Change::create(['subject_id' => $this->subject_id, 'entry_type' => static::type(), 'entry_id' => $this->id,
            'action' => $action, 'label' => mb_strimwidth($this->dateLabel().' · '.$this->summaryLine(), 0, 250, '…'),
            'fields' => $fields, 'before' => $before]);
    }
}
