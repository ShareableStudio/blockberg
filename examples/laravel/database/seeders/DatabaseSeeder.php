<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * The demo user of this local example app. Test credentials only, never use them anywhere else.
     */
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'demo@example.test'],
            ['name' => 'Demo User', 'password' => 'demo'],
        );
    }
}
