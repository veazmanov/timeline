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
        {--slug= : URL name for the subject (default: the file name)}
        {--name= : Display name (default: the file\'s subject or title)}
        {--replace : Delete an existing subject with this slug first}';

    protected $description = 'Import a subject from a map-timeline YAML file';

    public function handle(): int
    {
        $file = $this->argument('file');
        if (! is_file($file)) {
            $this->error("No such file: {$file}");

            return self::FAILURE;
        }
        $y = Yaml::parseFile($file);
        $slug = $this->option('slug') ?: strtolower(preg_replace('/[^a-z0-9]+/i', '-', pathinfo($file, PATHINFO_FILENAME)));

        if ($existing = Subject::where('slug', $slug)->first()) {
            if (! $this->option('replace')) {
                $this->error("A subject \"{$slug}\" exists already. Use --replace to overwrite it.");

                return self::FAILURE;
            }
            $existing->delete();
        }

        $date = function ($v, string $prefix = ''): array {
            if ($v === null || $v === '') {
                return [];
            }
            $d = PartialDate::parse(is_int($v) ? $v : (string) $v);
            $p = $prefix === '' ? '' : $prefix.'_';

            return [$p.'year' => $d->year, $p.'month' => $d->month, $p.'day' => $d->day];
        };

        DB::transaction(function () use ($y, $slug, $date) {
            $subject = Subject::create([
                'slug' => $slug,
                'name' => $this->option('name') ?: (($y['subject'] ?? '') ?: ($y['title'] ?? $slug)),
                'subtitle' => $y['subtitle'] ?? (isset($y['title']) && $this->option('name') ? $y['title'] : null),
                'description' => $y['description'] ?? null,
                'basemap' => is_string($y['basemap'] ?? null) ? $y['basemap'] : 'osm',
            ] + $date($y['born'] ?? null, 'born') + $date($y['died'] ?? null, 'died'));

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
                    'note' => $s['note'] ?? null, 'source' => $s['source'] ?? null,
                ] + $date($from, 'start') + $date($to, 'end'));
                if (! ($s['visit'] ?? false)) {
                    $prevTo = $to;
                }
            }
            foreach ($y['letters'] ?? [] as $l) {
                $subject->letters()->create(array_intersect_key($l, array_flip(['direction', 'correspondent', 'summary', 'reference', 'url'])) + $date($l['date']));
            }
            foreach ($y['publications'] ?? [] as $p) {
                $subject->publications()->create(array_intersect_key($p, array_flip(['title', 'short_title', 'note', 'url'])) + $date($p['date']));
            }
            foreach ($y['quotes'] ?? [] as $q) {
                $subject->quotes()->create(array_intersect_key($q, array_flip(['text', 'source_full', 'source_short', 'note'])) + $date($q['date']));
            }
            $this->info("Imported {$subject->name} as /{$slug}: ".collect(array_keys(Subject::TYPES))
                ->map(fn ($t) => $subject->{$t}()->count().' '.$t)->join(', '));
        });

        return self::SUCCESS;
    }
}
