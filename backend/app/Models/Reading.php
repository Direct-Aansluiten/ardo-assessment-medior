<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\ReadingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * The energy one device consumed in one hour.
 *
 * @property int             $id
 * @property int             $device_id
 * @property CarbonImmutable $hour_start Start of the hour, in UTC.
 * @property int|null        $energy     Watt-hours; null when the device was offline.
 */
#[Fillable(['hour_start', 'energy'])]
class Reading extends Model
{
    /** @use HasFactory<ReadingFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * @return BelongsTo<Device, $this>
     */
    public function device(): BelongsTo
    {
        return $this->belongsTo(Device::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'hour_start' => 'immutable_datetime',
            'energy'     => 'integer',
        ];
    }
}
