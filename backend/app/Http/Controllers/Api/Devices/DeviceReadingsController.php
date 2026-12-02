<?php

namespace App\Http\Controllers\Api\Devices;

use App\Actions\Api\Devices\GetDeviceReadingsAction;
use App\Http\Requests\Api\Devices\DeviceReadingsRequest;
use App\Http\Resources\Api\Devices\HourlyReadingResource;
use App\Models\Device;
use App\Models\User;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DeviceReadingsController
{
    /**
     * Readings
     *
     * Energy one device consumed per hour, for one calendar day in
     * Europe/Amsterdam. See docs/api.md for what `null`, `0` and the number of
     * entries mean.
     *
     * Any device the caller does not own is a 404 rather than a 403, so ids
     * cannot be probed for existence.
     *
     * @return AnonymousResourceCollection<int, HourlyReadingResource>
     */
    public function __invoke(
        DeviceReadingsRequest $request,
        Device $device,
        GetDeviceReadingsAction $action,
    ): AnonymousResourceCollection {
        /** @var User $user */
        $user = $request->user();

        abort_unless($user->can('view', $device), 404);

        return HourlyReadingResource::collection($action->execute($device, $request->day()));
    }
}
