<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(SourceTargetSeeder::class);

        User::updateOrCreate(['email' => 'editor@observatory.test'], ['name' => 'Pilot Editor', 'password' => 'observatory', 'role' => 'editor']);
        User::updateOrCreate(['email' => 'historian@observatory.test'], ['name' => 'Collector-Historian', 'password' => 'observatory', 'role' => 'reader']);

        if (app()->environment(['local', 'testing']) || $this->command?->confirm('Load the fictional demo dataset?', false)) {
            $this->call(DemoDatasetSeeder::class);
        }
    }
}
