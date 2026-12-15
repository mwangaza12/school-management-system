<?php

namespace Database\Seeders;

use App\Models\School;
use App\Support\Curriculum;
use App\Support\TenantContext;
use Illuminate\Database\Seeder;

/**
 * Provisions the SaaS tenants: one school per CBE stage. Since senior,
 * junior and primary are separate institutions under 2-6-3-3, each tenant
 * is limited to its own stage's class levels.
 */
class TenantSeeder extends Seeder
{
    public function run(): void
    {
        $schools = [
            [
                'name' => 'Umoja Primary School',
                'slug' => 'umoja-primary',
                'stage' => Curriculum::STAGE_PRIMARY,
                'email' => 'info@umojaprimary.ac.ke',
                'phone' => '+254700111222',
                'address' => 'Kawangware, Nairobi',
            ],
            [
                'name' => 'Umoja Junior School (JSS)',
                'slug' => 'umoja-junior',
                'stage' => Curriculum::STAGE_JUNIOR,
                'email' => 'info@umojajss.ac.ke',
                'phone' => '+254700333444',
                'address' => 'Kawangware, Nairobi',
            ],
            [
                'name' => 'Umoja High School',
                'slug' => 'umoja-high',
                'stage' => Curriculum::STAGE_SENIOR,
                'email' => 'info@umojahigh.ac.ke',
                'phone' => '+254700555666',
                'address' => 'Kawangware, Nairobi',
            ],
        ];

        foreach ($schools as $attributes) {
            School::firstOrCreate(['slug' => $attributes['slug']], $attributes);
        }
    }
}
