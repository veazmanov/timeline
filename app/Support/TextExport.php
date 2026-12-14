<?php

namespace App\Support;

use App\Models\Subject;
use Illuminate\Support\Collection;

/** The whole timeline as a plain-text file: the Entries page, in date order, with every note and source. */
class TextExport
{
    public static function make(Subject $subject): string
    {
        $out = [];
        $out[] = trim($subject->name.' '.($subject->lifespan() ? '('.$subject->lifespan().')' : ''));
        if ($subject->subtitle) {
            $out[] = $subject->subtitle;
        }
        if ($subject->description) {
            $out[] = '';
            $out[] = $subject->description;
        }

        $year = null;
        foreach ($subject->listing() as $g) {
            $e = $g->first();
            $y = (int) floor($e->span()[0]);
            if ($y !== $year) {
                $out[] = '';
                $out[] = '';
                $out[] = "== {$y} ==";
                $year = $y;
            }
            $out[] = '';
            $out[] = $e->dateLabel().' · '.ucfirst($e::label()).': '.self::heading($g);
            foreach (self::body($g) as $line) {
                $out[] = self::indent($line);
            }
        }

        return implode("\n", $out)."\n";
    }

    private static function heading(Collection $g): string
    {
        $e = $g->first();

        return match ($e::type()) {
            'locations' => $g->pluck('place')->join(', ').($e->elsewhere ? ' (elsewhere)' : ($e->visit ? ' (visit)' : ''))
                .($g->count() === 1 && $e->modern ? ' · today '.$e->modern : ''),
            'events' => $e->summaryLine().($e->elsewhere ? ' (elsewhere)' : ''),
            'publications' => $e->title.($e->title_translated ? " [{$e->title_translated}]" : ''),
            'quotes' => $e->citation(),
            'letters' => $e->summaryLine().($e->correspondent_place ? ' ('.$e->correspondent_place.')' : ''),
            default => $e->summaryLine(),
        };
    }

    /** @return string[] paragraphs under the heading */
    private static function body(Collection $g): array
    {
        $e = $g->first();
        $lines = [];

        if ($e::type() === 'locations') {
            foreach ($g as $l) {
                if ($l->note) {
                    $lines[] = ($g->count() > 1 ? $l->place.'. ' : '').$l->note;
                }
            }
            foreach ($g->map->citation()->filter()->unique() as $src) {
                $lines[] = 'Source: '.$src;
            }

            return $lines;
        }

        $lines = match ($e::type()) {
            'events' => [$e->place ? 'Place: '.$e->place : null, $e->note, $e->citation() ? 'Source: '.$e->citation() : null],
            'letters' => [$e->sent_from ? 'Sent from: '.$e->sent_from : null, $e->publication ? 'About: '.($e->publication->short_title ?: $e->publication->title) : null, $e->summary, $e->body, $e->body_translation ? "Translation:\n".$e->body_translation : null, trim(($e->citation() ? 'Source: '.$e->citation() : '').' '.($e->url ?? ''))],
            'publications' => self::book($e),
            'quotes' => ['“'.$e->text.'”', 'Source: '.($e->source?->full ?: $e->citation()), $e->note],
            default => [],
        };
        if ($e->caption ?? null) {
            $lines[] = 'Caption: '.$e->caption;
        }
        foreach ($e->images ?? [] as $img) {
            $lines[] = 'Picture: '.($img->caption ?: '(no caption)');
        }

        return array_values(array_filter($lines, fn ($l) => filled($l)));
    }

    private static function indent(string $text): string
    {
        return '    '.str_replace("\n", "\n    ", str_replace("\r\n", "\n", trim($text)));
    }

    /** A book: its note, the extracts from it as a whole, then its contents, each part with its own extracts. */
    private static function book(\App\Models\Publication $e): array
    {
        $extract = fn ($x) => '“'.$x->text.'”'.($x->translation ? ' — '.$x->translation : '').($x->locator ? ' ('.$x->locator.')' : '');
        $lines = array_merge([$e->note], $e->extracts->whereNull('part_id')->map($extract)->all());
        foreach ($e->parts as $part) {
            $lines[] = '§ '.$part->heading.($part->locator ? ' ('.$part->locator.')' : '');
            foreach ($e->extracts->where('part_id', $part->id) as $x) {
                $lines[] = '  '.$extract($x);
            }
        }

        return array_merge($lines, [$e->url, $e->citation() ? 'Source: '.$e->citation() : null]);
    }
}
