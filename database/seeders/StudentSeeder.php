<?php

namespace Database\Seeders;

use App\Models\Student;
use Illuminate\Database\Seeder;

class StudentSeeder extends Seeder
{
    public function run(): void
    {
        $totalRecords = 10000;
        $batchSize = 10;

        $iterations = $totalRecords / $batchSize;

        for ($i = 0; $i < $iterations; $i++) {

            Student::factory()->count($batchSize)->create();

            // message after each batch
            $this->command->info('Batch ' . ($i + 1) . ' inserted successfully');
        }

        $this->command->info('All students inserted successfully!');
    }
}