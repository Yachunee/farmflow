<?php

namespace App\Enums;

enum DeviceStatus: string
{
    case Active = 'active';
    case Maintenance = 'maintenance';
    case Disabled = 'disabled';
}
