<?php

namespace App\Enums;

/**
 * Who controls a zone's valve (farmflow.md §8).
 */
enum IrrigationMode: string
{
    case Auto = 'auto';
    case Manual = 'manual';
    case Off = 'off';

    public function label(): string
    {
        return match ($this) {
            self::Auto => 'Automatic',
            self::Manual => 'Manual',
            self::Off => 'Off',
        };
    }
}
