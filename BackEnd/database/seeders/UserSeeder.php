<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run()
    {
        User::create([
            'name' => 'Admin Wowo',
            'email' => 'admin@wowoclean.com',
            'password' => Hash::make('password123'),
            'role' => 'admin'
        ]);

        User::create([
            'name' => 'Operator Lapangan',
            'email' => 'user@wowoclean.com',
            'password' => Hash::make('password123'),
            'role' => 'user'
        ]);
    }
}