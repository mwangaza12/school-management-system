<?php

namespace Database\Seeders;

use App\Models\School;
use App\Models\User;
use App\Support\Curriculum;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * SaaS layout: one tenant per CBE stage (Primary, Junior/JSS, Senior),
     * each with its own admin user. A platform super admin can see and
     * switch between all tenants.
     */
    public function run(): void
    {
        $this->call(TenantSeeder::class);

        // Platform owner — manages tenants and can switch schools.
        User::firstOrCreate(
            ['email' => 'superadmin@example.com'],
            [
                'name' => 'Platform Super Admin',
                'password' => Hash::make('password'),
                'is_super_admin' => true,
                'school_id' => null,
            ],
        );

        // Demo data for every tenant school.
        foreach (School::orderBy('id')->get() as $school) {
            TenantContext::set($school);

            // One admin account per school (README password convention).
            User::firstOrCreate(
                ['email' => "admin@{$school->slug}.example.com"],
                [
                    'name' => "Administrator – {$school->name}",
                    'password' => Hash::make('password'),
                    'school_id' => $school->id,
                    'is_super_admin' => false,
                ],
            );

            $this->call(SchoolSeeder::class);
        }

        TenantContext::forget();
    }
}

