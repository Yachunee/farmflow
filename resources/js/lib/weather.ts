import {
    Cloud,
    CloudDrizzle,
    CloudFog,
    CloudLightning,
    CloudRain,
    CloudSnow,
    CloudSun,
    Sun,
    type LucideIcon,
} from 'lucide-react';

/** WMO weather interpretation code (Open-Meteo `weather_code`) to a label and icon. */
export function weatherCondition(code: number | null): {
    label: string;
    icon: LucideIcon;
} {
    if (code === null) {
        return { label: 'No data', icon: Cloud };
    }

    if (code === 0) return { label: 'Clear sky', icon: Sun };
    if (code <= 2) return { label: 'Partly cloudy', icon: CloudSun };
    if (code === 3) return { label: 'Overcast', icon: Cloud };
    if (code <= 48) return { label: 'Fog', icon: CloudFog };
    if (code <= 57) return { label: 'Drizzle', icon: CloudDrizzle };
    if (code <= 67) return { label: 'Rain', icon: CloudRain };
    if (code <= 77) return { label: 'Snow', icon: CloudSnow };
    if (code <= 82) return { label: 'Rain showers', icon: CloudRain };
    if (code <= 86) return { label: 'Snow showers', icon: CloudSnow };

    return { label: 'Thunderstorm', icon: CloudLightning };
}

export function celsius(value: number | null | undefined): string {
    return value === null || value === undefined
        ? '—'
        : `${Math.round(value)}°C`;
}

export function millimeters(value: number | null | undefined): string {
    return value === null || value === undefined
        ? '—'
        : `${value.toFixed(1)} mm`;
}

export function weekday(date: string): string {
    return new Date(`${date}T12:00:00`).toLocaleDateString(undefined, {
        weekday: 'short',
        month: 'short',
        day: 'numeric',
    });
}
