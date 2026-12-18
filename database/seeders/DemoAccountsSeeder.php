<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DemoAccountsSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'name' => 'Peternak Demo',
                'email' => 'peternak@siternak.test',
                'role' => 'peternak',
            ],
            [
                'name' => 'Pembeli Demo',
                'email' => 'pembeli@siternak.test',
                'role' => 'pembeli',
            ],
            [
                'name' => 'Admin Demo',
                'email' => 'admin@siternak.test',
                'role' => 'admin',
            ],
        ];

        foreach ($accounts as $account) {
            User::unguarded(function () use ($account) {
                User::updateOrCreate(
                    ['email' => $account['email']],
                    [
                        'name' => $account['name'],
                        'role' => $account['role'],
                        'password' => 'password',
                        'email_verified_at' => now(),
                    ]
                );
            });
        }
    }
}
