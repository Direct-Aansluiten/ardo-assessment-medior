<?php

namespace App\Enums;

enum DeviceType: string
{
    case Battery = 'battery';
    case EvCharger = 'ev_charger';
    case HeatPump = 'heat_pump';
}
