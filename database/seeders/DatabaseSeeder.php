<?php

namespace Database\Seeders;

use App\Models\Subject;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;

class DatabaseSeeder extends Seeder
{
    /** Seeds Kepler from the YAML the app grew out of. */
    public function run(): void
    {
        Artisan::call('timeline:import', ['file' => database_path('data/kepler.yaml'), '--name' => 'Johannes Kepler']);
        // The YAML has no "died"; Knobloch gives 15 November 1630 (Regensburg).
        $kepler = Subject::latest('id')->first();
        $kepler->update(['died_year' => 1630, 'died_month' => 11, 'died_day' => 15]);
        $this->command?->info('Johannes Kepler: '.route('subjects.show', $kepler));
    }
}
