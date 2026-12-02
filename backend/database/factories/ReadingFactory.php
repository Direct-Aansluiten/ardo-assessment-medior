<?php

namespace Database\Factories;

use App\Models\Device;
use App\Models\Reading;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Reading>
 */
class ReadingFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'device_id'  => Device::factory(),
            'hour_start' => now()->subDay()->startOfHour(),
            'energy'     => fake()->numberBetween(0, 3000),
        ];
    }

    public function offline(): static
    {
        return $this->state(['energy' => null]);
    }
}
