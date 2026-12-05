<?php

namespace Database\Factories;

use App\Models\Contract;
use App\Models\ContractService;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ContractService>
 */
class ContractServiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'contract_id' => Contract::factory(),
            'service_id' => Service::factory(),
            'starts_on' => today()->subMonth(),
            'ends_on' => null,
        ];
    }

    /**
     * Indicate that the service was stopped.
     */
    public function ended(): static
    {
        return $this->state(fn (array $attributes) => [
            'ends_on' => today()->subDay(),
        ]);
    }
}
