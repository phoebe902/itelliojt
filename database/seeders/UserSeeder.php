<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email'=>'admin@example.com'],
            ['username'=>'Administrator', 'first_name' => 'System', 'last_name' => 'Administrator', 'role' => \App\Enums\UserRole::Administrator, 'status' => 'active',
            'password'=> Hash::make('password123'),]
        );
    }
}
