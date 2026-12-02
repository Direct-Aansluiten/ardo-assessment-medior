<?php

namespace Database\Factories;

use App\Enums\DeviceType;
use App\Models\Device;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Device>
 */
class DeviceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $type = fake()->randomElement(DeviceType::cases());

        return [
            'user_id' => User::factory(),
            'name'    => match ($type) {
                DeviceType::Battery   => 'Thuisbatterij',
                DeviceType::EvCharger => 'Laadpaal',
                DeviceType::HeatPump  => 'Warmtepomp',
            },
            'type'         => $type,
            'online'       => true,
            'installed_at' => now()->subMonths(6),
        ];
    }

    public function offline(): static
    {
        return $this->state(['online' => false]);
    }
}
