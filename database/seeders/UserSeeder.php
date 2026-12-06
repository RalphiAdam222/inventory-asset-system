<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['name' => 'Admin Demo', 'email' => 'admin@demo.local', 'role' => User::ROLE_ADMIN],
            ['name' => 'Staff Demo', 'email' => 'staff@demo.local', 'role' => User::ROLE_STAFF],
            ['name' => 'User Demo', 'email' => 'user@demo.local', 'role' => User::ROLE_USER],
        ];

        foreach ($users as $user) {
            User::firstOrCreate(
                ['email' => $user['email']],
                [...$user, 'password' => 'demo123']
            );
        }
    }
}
