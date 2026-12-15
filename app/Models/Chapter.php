<?php

namespace App\Models;

use App\Support\PartialDate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Chapter extends Model
{
    protected $fillable = ['title', 'start_year', 'start_month', 'start_day', 'end_year', 'end_month', 'end_day'];

    public function documents(): HasMany
    {
        return $this->hasMany(ArchiveDocument::class);
    }

    public function start(): float
    {
        return (new PartialDate($this->start_year, $this->start_month, $this->start_day))->start();
    }

    public function end(): float
    {
        return (new PartialDate($this->end_year, $this->end_month, $this->end_day))->end();
    }

    // Insert headings before their first group, even when a period has no entries.
    // A null heading marks the return to entries outside any chapter.
    public static function headings(Collection $chapters, Collection $groups, bool $narrativeOrder = false): array
    {
        $starts = [];
        $ends = [];
        $indexAtOrAfter = static function (float $date) use ($groups, $narrativeOrder): int {
            foreach ($groups as $i => $group) {
                $entry = $group->first();
                $orderDate = $narrativeOrder && $entry instanceof \App\Models\Letter ? $entry->displayDate()->start() : $entry->sortKey();
                if ($orderDate >= round($date, 8)) {
                    return $i;
                }
            }

            return $groups->count();
        };

        foreach ($chapters as $chapter) {
            $starts[$indexAtOrAfter($chapter->start())][] = $chapter;
            $end = $indexAtOrAfter($chapter->end());
            if ($end < $groups->count()) {
                $ends[$end][] = null;
            }
        }

        // Work each boundary independently: chapter ranges may share a boundary year, so a later
        // chapter's heading can appear before the earlier chapter's closing divider.
        $headings = [];
        foreach (array_unique([...array_keys($starts), ...array_keys($ends)]) as $i) {
            $headings[$i] = [...($ends[$i] ?? []), ...($starts[$i] ?? [])];
        }

        return $headings;
    }
}
