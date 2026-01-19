<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Admin',
            'email' => 'admin@vitalfarma.com',
            'password' => Hash::make('password123'),
        ]);

        User::create([
            'name' => 'Empleado',
            'email' => 'empleado@vitalfarma.com',
            'password' => Hash::make('password123'),
        ]);

        User::create([
            'name' => 'Gerente',
            'email' => 'gerente@vitalfarma.com',
            'password' => Hash::make('password123'),
        ]);
    }
}
