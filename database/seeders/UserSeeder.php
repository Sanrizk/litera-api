<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@litera.app'],
            [
                'name' => 'Admin Litera',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ]
        );

        User::updateOrCreate(
            ['email' => 'reader@litera.app'],
            [
                'name' => 'Reader Litera',
                'password' => Hash::make('password'),
                'role' => 'reader',
            ]
        );

        User::updateOrCreate(
            ['email' => 'member@litera.app'],
            [
                'name' => 'Member Litera',
                'password' => Hash::make('password'),
                'role' => 'reader',
            ]
        );
    }
}
