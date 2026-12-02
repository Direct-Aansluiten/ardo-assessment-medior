<?php

namespace App\Http\Controllers\Api\Devices;

use App\Actions\Api\Devices\ListDevicesAction;
use App\Http\Resources\Api\Devices\DeviceResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class DeviceIndexController
{
    /**
     * Devices
     *
     * The authenticated user's own devices, in the order they were added. An
     * empty list means the account has no devices yet.
     *
     * @return AnonymousResourceCollection<int, DeviceResource>
     */
    public function __invoke(Request $request, ListDevicesAction $action): AnonymousResourceCollection
    {
        /** @var User $user */
        $user = $request->user();

        return DeviceResource::collection($action->execute($user));
    }
}
