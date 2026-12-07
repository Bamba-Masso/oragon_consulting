<?php

namespace Database\Factories;

use App\Models\Contract;
use App\Models\ContractRenewal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContractRenewal>
 */
class ContractRenewalFactory extends Factory
{
    /**
     * Define the model's default state: a fixed-term contract extended by one year.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'contract_id' => Contract::factory()->fixedTerm(),
            'previous_type' => Contract::FIXED_TERM,
            'previous_ends_on' => today(),
            'new_type' => Contract::FIXED_TERM,
            'new_ends_on' => today()->addYear(),
        ];
    }

    /**
     * Indicate that the fixed-term contract became open-ended (CDI).
     */
    public function toOpenEnded(): static
    {
        return $this->state(fn (array $attributes) => [
            'new_type' => Contract::OPEN_ENDED,
            'new_ends_on' => null,
        ]);
    }
}
