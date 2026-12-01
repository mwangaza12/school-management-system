<?php

namespace Database\Factories;

use App\Models\FeePayment;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeePayment>
 */
class FeePaymentFactory extends Factory
{
    protected $model = FeePayment::class;

    public function definition(): array
    {
        $method = fake()->randomElement(['Cash', 'Bank Transfer', 'M-Pesa', 'M-Pesa', 'Cheque']);

        return [
            'student_id' => Student::factory(),
            'terms' => fake()->randomElement(FeePayment::TERMS),
            'amount_paid' => fake()->randomElement([500, 1000, 1500, 2000, 2500, 5000, 7500, 10000, 15000]),
            'payment_date' => fake()->dateTimeBetween('-6 months', 'now'),
            'payment_method' => $method,
            'reference' => $method === 'M-Pesa'
                ? 'QGR' . strtoupper(fake()->bothify('??????#'))
                : fake()->bothify('RCPT-#####'),
        ];
    }
}
