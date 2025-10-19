<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Transaction>
 */
class TransactionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'id' => \Illuminate\Support\Str::uuid(),
            'customer_id' => 1,
            'receiver_id' => 1,
            'platform' => $this->faker->randomElement(['venmo', 'cashapp', 'paypal', 'zelle', 'applepay']),
            'amount' => $this->faker->randomFloat(2, 1, 1000),
            'original_amount' => $this->faker->randomFloat(2, 1, 1000),
            'status' => $this->faker->randomElement(['pending', 'completed', 'failed']),
            'screenshot' => $this->faker->optional()->imageUrl(640, 480, 'business', true, 'Transaction Screenshot'),
        ];
    }
}
