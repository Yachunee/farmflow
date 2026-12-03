import { Link } from '@inertiajs/react';
import { MapPinned, Plus } from 'lucide-react';

import { Page } from '@/components/page-header';
import { Button } from '@/components/ui/button';
import { EmptyState } from '@/components/ui/empty-state';
import { ZoneCard } from '@/components/zone-card';
import farm from '@/routes/farm';
import type { ZoneSummary } from '@/types';

export default function Locations({ zones }: { zones: ZoneSummary[] }) {
    return (
        <Page
            title="Monitoring zones"
            description="Each zone has its own crop, sensors and moisture thresholds."
            actions={
                <Button asChild>
                    <Link href={farm.locations.create()}>
                        <Plus />
                        Add zone
                    </Link>
                </Button>
            }
        >
            {zones.length === 0 ? (
                <EmptyState
                    icon={MapPinned}
                    title="No zones yet"
                    description="Create a zone for each irrigated area of the farm."
                    className="bg-card"
                />
            ) : (
                <div className="grid gap-3 sm:grid-cols-2 xl:grid-cols-3 md:gap-4">
                    {zones.map((zone) => (
                        <ZoneCard key={zone.id} zone={zone} href={farm.locations.show.url(zone.id)} />
                    ))}
                </div>
            )}
        </Page>
    );
}
