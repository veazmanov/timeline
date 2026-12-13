<?php

namespace App\Console\Commands;

use App\Models\Subject;
use App\Support\PartialDate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Yaml\Yaml;

/**
 * Import a project file from the old map-timeline app (title, born, basemap, stages)
 * plus optional letters:, publications: and quotes: lists in the same style.
 */
class ImportYaml extends Command
{
    protected $signature = 'timeline:import {file : Path to the YAML file}
        {--name= : Display name (default: the file\'s subject or title)}';

    protected $description = 'Import a subject from a map-timeline YAML file';

    public function handle(): int
    {
        $file = $this->argument('file');
        if (! is_file($file)) {
            $this->error("No such file: {$file}");

            return self::FAILURE;
        }
        $y = Yaml::parseFile($file);
        $fallback = pathinfo($file, PATHINFO_FILENAME);

        $date = function ($v, string $prefix = ''): array {
            if ($v === null || $v === '') {
                return [];
            }
            $d = PartialDate::parse(is_int($v) ? $v : (string) $v);
            $p = $prefix === '' ? '' : $prefix.'_';

            return [$p.'year' => $d->year, $p.'month' => $d->month, $p.'day' => $d->day];
        };

        DB::transaction(function () use ($y, $fallback, $date) {
            $subject = Subject::start([
                'name' => $this->option('name') ?: (($y['subject'] ?? '') ?: ($y['title'] ?? $fallback)),
                'subtitle' => $y['subtitle'] ?? (isset($y['title']) && $this->option('name') ? $y['title'] : null),
                'description' => $y['description'] ?? null,
                'basemap' => 'natural', // the file's tile map is ignored: the self-hosted map needs no outside service
            ] + $date($y['born'] ?? null, 'born') + $date($y['died'] ?? null, 'died'));

            // A reference in the old free-text form → a work in the central list, plus its page.
            $cite = function (?string $text, ?string $full = null) use ($subject): array {
                if (blank($text)) {
                    return [];
                }
                [$short, $locator] = \App\Models\Source::split($text);

                return ['source_id' => \App\Models\Source::findOrAdd($subject, $short, $full)->id, 'source_locator' => $locator];
            };
            $prevTo = null;
            foreach ($y['stages'] ?? [] as $i => $s) {
                // The old format allowed a missing from or to; fill it from the neighbouring stage.
                $from = $s['from'] ?? $prevTo ?? $s['to'] ?? null;
                $to = $s['to'] ?? $from;
                if ($from === null) {
                    throw new \RuntimeException('Stage '.($i + 1).' ('.($s['place'] ?? '?').') has no dates.');
                }
                $subject->locations()->create([
                    'place' => $s['place'], 'modern' => $s['modern'] ?? null,
                    'lat' => $s['lat'], 'lon' => $s['lon'],
                    'visit' => (bool) ($s['visit'] ?? false), 'label' => $s['label'] ?? 'right',
                    'note' => $s['note'] ?? null,
                ] + $cite($s['source'] ?? null) + $date($from, 'start') + $date($to, 'end'));
                if (! ($s['visit'] ?? false)) {
                    $prevTo = $to;
                }
            }
            foreach ($y['events'] ?? [] as $ev) {
                $subject->events()->create(array_intersect_key($ev, array_flip(['title', 'note'])) + $date($ev['date']));
            }
            foreach ($y['letters'] ?? [] as $l) {
                $subject->letters()->create(array_intersect_key($l, array_flip(['direction', 'correspondent', 'summary', 'url'])) + $cite($l['reference'] ?? null) + $date($l['date']));
            }
            foreach ($y['publications'] ?? [] as $p) {
                $subject->publications()->create(array_intersect_key($p, array_flip(['title', 'short_title', 'note', 'url'])) + $date($p['date']));
            }
            foreach ($y['quotes'] ?? [] as $q) {
                $subject->quotes()->create(array_intersect_key($q, array_flip(['text', 'note'])) + $cite($q['source_short'] ?? null, $q['source_full'] ?? null) + $date($q['date']));
            }
            $this->info("Imported {$subject->name}: ".collect(array_keys(Subject::TYPES))
                ->map(fn ($t) => $subject->{$t}()->count().' '.$t)->join(', '));
            $this->line('Private link: '.route('subjects.show', $subject));
        });

        return self::SUCCESS;
    }
}
