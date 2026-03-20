<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Student;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Student::firstOrCreate(
            ['email' => 'Admin@gmail.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make('admin@123'),
                'course' => 'Administration',
                'role' => 'admin',
                'status' => 'active',
                'image' => null,
            ]
        );

        Student::firstOrCreate(
            ['email' => 'saurav.elsner@gmail.com'],
            [
                'name' => 'Saurav Kirar',
                'password' => Hash::make('saurav@123'),
                'course' => 'Administration',
                'role' => 'admin',
                'status' => 'active',
                'image' => null,
            ]
        );
    }
}