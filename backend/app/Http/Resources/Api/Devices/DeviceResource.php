<?php

namespace App\Http\Resources\Api\Devices;

use App\Models\Device;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Device
 */
class DeviceResource extends JsonResource
{
    /**
     * @return array<string, int|string|bool>
     */
    public function toArray(Request $request): array
    {
        /** @var Device $device */
        $device = $this->resource;

        return [
            'id'           => $device->id,
            'name'         => $device->name,
            'type'         => $device->type->value,
            'online'       => $device->online,
            'installed_at' => $device->installed_at->utc()->toIso8601ZuluString(),
        ];
    }
}
