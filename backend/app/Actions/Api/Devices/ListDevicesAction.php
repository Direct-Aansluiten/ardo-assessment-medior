<?php

namespace App\Actions\Api\Devices;

use App\Models\Device;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class ListDevicesAction
{
    /**
     * The user's own devices, in the order they were added.
     *
     * @return Collection<int, Device>
     */
    public function execute(User $user): Collection
    {
        return $user->devices()
            ->orderBy('id')
            ->get();
    }
}
