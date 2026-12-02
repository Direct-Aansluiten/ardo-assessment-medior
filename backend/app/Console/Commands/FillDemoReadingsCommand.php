<?php

namespace App\Console\Commands;

use App\Demo\DemoReadings;
use App\Models\Device;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('demo:fill-readings')]
#[Description('Top up the demo readings of every device to the last hour that has ended')]
class FillDemoReadingsCommand extends Command
{
    public function handle(DemoReadings $readings): int
    {
        $written = 0;

        Device::query()->each(function (Device $device) use ($readings, &$written) {
            $written += $readings->fill($device);
        });

        $this->components->info("Wrote {$written} hourly readings.");

        return self::SUCCESS;
    }
}
