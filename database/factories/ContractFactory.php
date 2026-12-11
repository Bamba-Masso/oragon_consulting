<?php

namespace Database\Factories;

use App\Models\Contract;
use App\Models\Organization;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contract>
 */
class ContractFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'organization_id' => Organization::factory(),
            'type' => Contract::OPEN_ENDED,
            'starts_on' => today()->subYear(),
            'ends_on' => null,
            'terminated_on' => null,
        ];
    }

    /**
     * Indicate that the contract is a fixed-term contract (CDD) still in progress.
     */
    public function fixedTerm(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => Contract::FIXED_TERM,
            'ends_on' => today()->addMonths(6),
        ]);
    }

    /**
     * Indicate that the contract is a consulting contract still in progress.
     */
    public function consulting(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => Contract::CONSULTING,
            'ends_on' => today()->addMonths(3),
        ]);
    }

    /**
     * Indicate that the fixed-term contract (CDD) ended yesterday.
     */
    public function expired(): static
    {
        return $this->state(fn (array $attributes) => [
            'type' => Contract::FIXED_TERM,
            'ends_on' => today()->subDay(),
        ]);
    }

    /**
     * Indicate that the contract was terminated today.
     */
    public function terminated(): static
    {
        return $this->state(fn (array $attributes) => [
            'terminated_on' => today(),
        ]);
    }
}
