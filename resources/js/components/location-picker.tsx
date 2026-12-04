import 'leaflet/dist/leaflet.css';

import L from 'leaflet';
import markerIcon2x from 'leaflet/dist/images/marker-icon-2x.png';
import markerIcon from 'leaflet/dist/images/marker-icon.png';
import markerShadow from 'leaflet/dist/images/marker-shadow.png';
import { LocateFixed, Search } from 'lucide-react';
import { useEffect, useState } from 'react';
import { LayersControl, MapContainer, Marker, TileLayer, useMap, useMapEvents } from 'react-leaflet';

import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';

// Vite does not resolve Leaflet's default icon URLs from its CSS, so wire them in explicitly;
// _getIconUrl would otherwise prefix them with a guessed image path.
delete (L.Icon.Default.prototype as unknown as { _getIconUrl?: unknown })._getIconUrl;
L.Icon.Default.mergeOptions({ iconUrl: markerIcon, iconRetinaUrl: markerIcon2x, shadowUrl: markerShadow });

/** Shown before anything is pinned: the Philippines. */
const DEFAULT_CENTER: [number, number] = [12.8797, 121.774];

export type PickedLocation = { latitude: string; longitude: string; address?: string };

type PhotonFeature = {
    geometry: { coordinates: [number, number] };
    properties: { name?: string; street?: string; city?: string; county?: string; state?: string; country?: string };
};

function describe(feature: PhotonFeature): string {
    const { name, street, city, county, state, country } = feature.properties;

    return [name, street, city ?? county, state, country].filter((part, index, parts) => part && parts.indexOf(part) === index).join(', ');
}

function toFixed7(value: number): string {
    return value.toFixed(7);
}

/**
 * Searchable map for pinning a farm's location. Reports the pinned coordinates (and a looked-up
 * address) through onChange, and the IANA timezone of the pin, from Open-Meteo, through onTimezone.
 */
export function LocationPicker({
    latitude,
    longitude,
    address,
    onChange,
    onTimezone,
}: {
    latitude: string;
    longitude: string;
    address: string;
    onChange: (location: PickedLocation) => void;
    onTimezone: (timezone: string) => void;
}) {
    const lat = Number(latitude);
    const lng = Number(longitude);
    const pin: [number, number] | null = latitude !== '' && longitude !== '' && Number.isFinite(lat) && Number.isFinite(lng) ? [lat, lng] : null;

    const [query, setQuery] = useState('');
    const [results, setResults] = useState<PhotonFeature[]>([]);
    const [locating, setLocating] = useState(false);

    useEffect(() => {
        if (query.trim().length < 3) {
            setResults([]);

            return;
        }

        const controller = new AbortController();
        const timer = setTimeout(() => {
            fetch(`https://photon.komoot.io/api/?q=${encodeURIComponent(query)}&limit=5`, { signal: controller.signal })
                .then((response) => response.json())
                .then((json: { features: PhotonFeature[] }) => setResults(json.features ?? []))
                .catch(() => setResults([]));
        }, 400);

        return () => {
            clearTimeout(timer);
            controller.abort();
        };
    }, [query]);

    const place = (nextLat: number, nextLng: number, nextAddress?: string) => {
        onChange({ latitude: toFixed7(nextLat), longitude: toFixed7(nextLng), address: nextAddress });

        fetch(`https://api.open-meteo.com/v1/forecast?latitude=${nextLat}&longitude=${nextLng}&timezone=auto&forecast_days=1`)
            .then((response) => response.json())
            .then((json: { timezone?: string }) => json.timezone && onTimezone(json.timezone))
            .catch(() => undefined);

        if (nextAddress === undefined && address.trim() === '') {
            fetch(`https://photon.komoot.io/reverse?lat=${nextLat}&lon=${nextLng}`)
                .then((response) => response.json())
                .then((json: { features: PhotonFeature[] }) => {
                    const found = json.features?.[0];

                    if (found) {
                        onChange({ latitude: toFixed7(nextLat), longitude: toFixed7(nextLng), address: describe(found) });
                    }
                })
                .catch(() => undefined);
        }
    };

    const choose = (feature: PhotonFeature) => {
        const [foundLng, foundLat] = feature.geometry.coordinates;
        setQuery('');
        setResults([]);
        place(foundLat, foundLng, describe(feature));
    };

    const locateMe = () => {
        setLocating(true);
        navigator.geolocation.getCurrentPosition(
            (position) => {
                setLocating(false);
                place(position.coords.latitude, position.coords.longitude);
            },
            () => setLocating(false),
            { enableHighAccuracy: true, timeout: 10000 },
        );
    };

    return (
        <div className="grid gap-2">
            <div className="relative flex gap-2">
                <div className="relative flex-1">
                    <Search className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" aria-hidden />
                    <Input
                        type="search"
                        aria-label="Search for a place"
                        placeholder="Search a town, barangay or landmark"
                        className="pl-9"
                        value={query}
                        onChange={(event) => setQuery(event.target.value)}
                        onKeyDown={(event) => {
                            if (event.key === 'Enter') {
                                event.preventDefault();

                                if (results[0]) {
                                    choose(results[0]);
                                }
                            }
                        }}
                    />
                    {results.length > 0 && (
                        <ul className="absolute z-[1000] mt-1 w-full overflow-hidden rounded-md border bg-popover text-sm shadow-md" role="listbox">
                            {results.map((feature, index) => (
                                <li key={index}>
                                    <button type="button" className="w-full px-3 py-2 text-left hover:bg-muted" onClick={() => choose(feature)}>
                                        {describe(feature)}
                                    </button>
                                </li>
                            ))}
                        </ul>
                    )}
                </div>
                {'geolocation' in navigator && (
                    <Button type="button" variant="outline" onClick={locateMe} disabled={locating} aria-label="Use my location">
                        <LocateFixed />
                        <span className="hidden sm:inline">{locating ? 'Locating…' : 'My location'}</span>
                    </Button>
                )}
            </div>

            <div className="isolate h-64 overflow-hidden rounded-[13px] border md:h-72">
                <MapContainer center={pin ?? DEFAULT_CENTER} zoom={pin ? 15 : 5} className="size-full" scrollWheelZoom>
                    <LayersControl position="topright">
                        <LayersControl.BaseLayer checked name="Map">
                            <TileLayer
                                attribution='&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                                url="https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png"
                            />
                        </LayersControl.BaseLayer>
                        <LayersControl.BaseLayer name="Satellite">
                            <TileLayer
                                attribution="Imagery &copy; Esri"
                                url="https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}"
                            />
                        </LayersControl.BaseLayer>
                    </LayersControl>
                    <ClickToPin onPick={place} />
                    <FollowPin pin={pin} />
                    {pin && (
                        <Marker
                            position={pin}
                            draggable
                            eventHandlers={{
                                dragend: (event) => {
                                    const { lat: draggedLat, lng: draggedLng } = (event.target as L.Marker).getLatLng();
                                    place(draggedLat, draggedLng);
                                },
                            }}
                        />
                    )}
                </MapContainer>
            </div>
            <p className="text-[12px] text-muted-foreground">Search, click the map, or drag the pin. Timezone is set from the pin.</p>
        </div>
    );
}

function ClickToPin({ onPick }: { onPick: (lat: number, lng: number) => void }) {
    useMapEvents({ click: (event) => onPick(event.latlng.lat, event.latlng.lng) });

    return null;
}

/** Pans to the pin whenever it moves from outside the map (search, typed coordinates). */
function FollowPin({ pin }: { pin: [number, number] | null }) {
    const map = useMap();
    const lat = pin?.[0];
    const lng = pin?.[1];

    useEffect(() => {
        if (lat !== undefined && lng !== undefined) {
            map.setView([lat, lng], Math.max(map.getZoom(), 15));
        }
    }, [map, lat, lng]);

    return null;
}
