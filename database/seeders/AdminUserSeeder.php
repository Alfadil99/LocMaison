<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    /**
     * Create or refresh the local development administrator account.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('The demo administrator seeder may only run in the local environment.');
        }

        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@locmaison.local')],
            [
                'name' => 'Administrateur LocMaison',
                'password' => env('ADMIN_PASSWORD', 'LocMaison!Admin-2026-7Qm9'),
                'role' => 'admin',
                'status' => 'active',
            ],
        );
    }
}
