<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

class StudentFactory extends Factory
{
    protected $model = Student::class;

    public function definition(): array
    {
        return [
            'name'     => fake()->name(),
            'email' => fake()->unique()->userName() . rand(100,99999) . '@gmail.com',
            'course'   => fake()->randomElement([
                'BCA', 'MCA', 'BBA', 'MBA',
                'B.Tech', 'M.Tech', 'B.Sc', 'M.Sc',
                'B.Com', 'M.Com', 'BA', 'MA',
            ]),
            'password' => Hash::make('password123'),
            'role'     => 'user',
            'status'   => fake()->randomElement(['active', 'inactive']),
            'image'    => null,
        ];
    }
}