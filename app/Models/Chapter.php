<?php

namespace App\Models;

use App\Support\PartialDate;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Chapter extends Model
{
    protected $fillable = ['title', 'start_year', 'start_month', 'start_day', 'end_year', 'end_month', 'end_day'];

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
    public static function headings(Collection $chapters, Collection $groups): array
    {
        $headings = [];
        $i = 0;
        foreach ($chapters as $chapter) {
            while (isset($groups[$i]) && $groups[$i]->first()->sortKey() < round($chapter->start(), 8)) {
                $i++;
            }
            $headings[$i][] = $chapter;
            while (isset($groups[$i]) && $groups[$i]->first()->sortKey() < round($chapter->end(), 8)) {
                $i++;
            }
            if (isset($groups[$i])) {
                $headings[$i][] = null;
            }
        }

        return $headings;
    }
}
