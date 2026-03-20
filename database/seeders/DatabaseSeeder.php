<?php

namespace Database\Seeders;

use App\Models\Student;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Admin account
        $this->call([
            AdminSeeder::class,
             StudentSeeder::class,
        ]);

        // 1000 fake students
     //  Student::factory(1000)->create();
    //    $this->call([
    //         StudentSeeder::class,
    //     ]);
    }
}
