<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Nightly backup: a consistent copy of the SQLite database (VACUUM INTO works while the app is in use)
 * and the uploaded photos, into {dir}/YYYY-MM-DD/. Keeps the last --keep days. Run from cron.
 */
class Backup extends Command
{
    protected $signature = 'timeline:backup {dir : Where the dated backup folders go, e.g. ~/backups/timeline} {--keep=14 : Days of backups to keep}';

    protected $description = 'Back up the database and uploaded photos into a dated folder';

    public function handle(): int
    {
        $root = rtrim(preg_replace('#^~(?=/|$)#', (string) getenv('HOME'), $this->argument('dir')), '/');
        $day = now()->format('Y-m-d');
        $dest = "{$root}/{$day}";
        File::ensureDirectoryExists($dest);

        $db = "{$dest}/database.sqlite";
        File::delete($db); // VACUUM INTO refuses to overwrite; a second run the same day replaces it
        DB::statement('VACUUM INTO ?', [$db]);

        $photos = storage_path('app/private/images');
        if (File::isDirectory($photos)) {
            File::deleteDirectory("{$dest}/images");
            File::copyDirectory($photos, "{$dest}/images");
        }

        // Keep the last --keep days of dated folders; anything else in the folder is left alone.
        $keep = max(1, (int) $this->option('keep'));
        $cutoff = now()->subDays($keep - 1)->format('Y-m-d');
        foreach (File::directories($root) as $dir) {
            $name = basename($dir);
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $name) && $name < $cutoff) {
                File::deleteDirectory($dir);
            }
        }

        // History (undoable changes) is kept for six months.
        \App\Models\Change::where('created_at', '<', now()->subMonths(6))->delete();

        $size = collect(File::allFiles($dest))->sum(fn ($f) => $f->getSize());
        $this->info(sprintf('%s backed up to %s (%.1f MB)', now()->toDateTimeString(), $dest, $size / 1e6));

        return self::SUCCESS;
    }
}
