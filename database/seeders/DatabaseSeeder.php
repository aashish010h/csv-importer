<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! config('demo.enabled')) {
            return;
        }

        // Safe to run again: it never creates a second demo user
        User::updateOrCreate(
            ['email' => config('demo.email')],
            ['name' => 'Demo User', 'password' => config('demo.password')],
        );
    }
}
