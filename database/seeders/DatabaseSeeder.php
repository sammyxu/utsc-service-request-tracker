<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * The demo data has published passwords, so it is seeded only in the local and
     * testing environments: an allowlist, so production, staging and a mistyped
     * environment all get nothing. DemoSeeder checks again itself, so
     * db:seed --class=DemoSeeder --force cannot get round this (SD-24).
     */
    public function run(): void
    {
        if (app()->environment(['local', 'testing'])) {
            $this->call(DemoSeeder::class);
        }
    }
}
