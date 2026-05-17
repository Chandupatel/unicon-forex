<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@admin.com'], // unique check
            [
                'name'     => 'Admin',
                'email'    => 'admin@example.com',
                'password' => Hash::make('Admin@123'),
                // 'role'     => 'admin',   // agar role column hai
                'is_admin' => 1,      // agar is_admin column hai
            ]
        );
    }
}
