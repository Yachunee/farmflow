<?php

namespace App\Enums;

enum SensorType: string
{
    case SoilMoisture = 'soil_moisture';
    case Temperature = 'temperature';
    case Humidity = 'humidity';
    case WaterLevel = 'water_level';

    public function label(): string
    {
        return match ($this) {
            self::SoilMoisture => 'Soil moisture',
            self::Temperature => 'Temperature',
            self::Humidity => 'Humidity',
            self::WaterLevel => 'Water level',
        };
    }
}
