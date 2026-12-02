<?php

namespace App\Http\Resources\Api\Devices;

use App\Data\Devices\HourlyReadingData;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin HourlyReadingData
 */
class HourlyReadingResource extends JsonResource
{
    /**
     * @return array<string, string|int|null>
     */
    public function toArray(Request $request): array
    {
        /** @var HourlyReadingData $reading */
        $reading = $this->resource;

        return [
            'hour_start' => $reading->hourStart->utc()->toIso8601ZuluString(),
            'energy'     => $reading->energy,
        ];
    }
}
