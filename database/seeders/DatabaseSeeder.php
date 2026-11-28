<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SourceTargetSeeder::class);

        // Demo logins use a published password, so they only ever exist on a developer's machine.
        // On a deployed site, create real accounts with `php artisan observatory:create-user`.
        if (app()->environment(['local', 'testing'])) {
            User::updateOrCreate(['email' => 'editor@observatory.test'], ['name' => 'Pilot Editor', 'password' => 'observatory', 'role' => 'editor']);
            User::updateOrCreate(['email' => 'historian@observatory.test'], ['name' => 'Collector-Historian', 'password' => 'observatory', 'role' => 'reader']);
            $this->call(DemoDatasetSeeder::class);

            return;
        }

        // Elsewhere the fictional dataset loads only on request, and needs a real editor account first.
        if (filter_var(env('OBSERVATORY_DEMO_DATA', false), FILTER_VALIDATE_BOOL)) {
            if (! User::where('role', 'editor')->exists()) {
                $this->command?->warn('OBSERVATORY_DEMO_DATA is set, but no editor exists yet. Run observatory:create-user --role=editor, then seed again.');

                return;
            }
            $this->call(DemoDatasetSeeder::class);
        }
    }
}
