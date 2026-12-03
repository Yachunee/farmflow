import { Tractor } from 'lucide-react';

import { Page } from '@/components/page-header';
import { SectionCard } from '@/components/section-card';
import { EmptyState } from '@/components/ui/empty-state';

/** Shown on farm pages when the signed-in account is not linked to a farm yet. */
export default function Unassigned() {
    return (
        <Page title="No farm assigned">
            <SectionCard title="Waiting for your System Administrator">
                <EmptyState
                    icon={Tractor}
                    title="Your account is not linked to a farm yet"
                    description="Ask your System Administrator to assign you to a farm. Your zones, weather and irrigation appear here once that is done."
                />
            </SectionCard>
        </Page>
    );
}
