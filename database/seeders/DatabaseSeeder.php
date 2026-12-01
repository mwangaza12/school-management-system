<?php

namespace Database\Seeders;

use App\Models\User;
// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Admin account documented in the README (password: "password").
        User::factory()->create([
            'name' => 'School Administrator',
            'email' => 'admin@example.com',
        ]);

        // Realistic school data: streams, forms, subjects, staff, students,
        // exams & results, fee structure and payments.
        $this->call(SchoolSeeder::class);
    }
}
