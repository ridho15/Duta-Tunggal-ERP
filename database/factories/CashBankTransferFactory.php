<?php

namespace Database\Factories;

use App\Models\ChartOfAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\CashBankTransfer>
 */
class CashBankTransferFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'number' => 'TRF-' . now()->format('Ymd') . '-' . $this->faker->unique()->numberBetween(1, 9999),
            'date' => now(),
            'from_coa_id' => \App\Models\ChartOfAccount::factory(),
            'to_coa_id' => \App\Models\ChartOfAccount::factory(),
            'amount' => $this->faker->numberBetween(1000, 100000),
            'description' => $this->faker->sentence,
            'status' => 'draft',
        ];
    }
}
