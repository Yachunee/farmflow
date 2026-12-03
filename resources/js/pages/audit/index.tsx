import { Link, router } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, ScrollText } from 'lucide-react';

import { Field, NativeSelect } from '@/components/field';
import { Page } from '@/components/page-header';
import { SectionCard } from '@/components/section-card';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { EmptyState } from '@/components/ui/empty-state';
import { dateTime } from '@/lib/format';
import audit from '@/routes/audit';

type Entry = {
    id: number;
    action: string;
    description: string;
    changes: Record<string, { from: unknown; to: unknown }> | null;
    user: string | null;
    farm: string | null;
    ip_address: string | null;
    created_at: string;
};

type Props = {
    logs: {
        data: Entry[];
        current_page: number;
        last_page: number;
        total: number;
        prev_page_url: string | null;
        next_page_url: string | null;
    };
    filters: { farm_id: number | null; group: string | null };
    groups: string[];
    farms: { id: number; name: string }[];
};

const show = (value: unknown) =>
    value === null || value === undefined || value === '' ? '—' : String(value);

const label = (attribute: string) => attribute.replaceAll('_', ' ');

export default function AuditIndex({ logs, filters, groups, farms }: Props) {
    const filter = (next: Partial<Props['filters']>) => {
        const query = Object.fromEntries(
            Object.entries({ ...filters, ...next }).filter(([, value]) => value !== null && value !== ''),
        );

        router.get(audit.index.url(), query, { preserveScroll: true, replace: true });
    };

    return (
        <Page
            title="Audit log"
            description="Who changed what: manual watering, recommendations, zone thresholds, schedules, devices, tokens, users and farms."
        >
            <SectionCard title="Filters">
                <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <Field label="Area" htmlFor="group">
                        <NativeSelect id="group" value={filters.group ?? ''} onChange={(event) => filter({ group: event.target.value || null })}>
                            <option value="">Everything</option>
                            {groups.map((group) => (
                                <option key={group} value={group} className="capitalize">
                                    {group}
                                </option>
                            ))}
                        </NativeSelect>
                    </Field>
                    {farms.length > 0 && (
                        <Field label="Farm" htmlFor="farm_id">
                            <NativeSelect
                                id="farm_id"
                                value={filters.farm_id ?? ''}
                                onChange={(event) => filter({ farm_id: event.target.value ? Number(event.target.value) : null })}
                            >
                                <option value="">All farms</option>
                                {farms.map((farm) => (
                                    <option key={farm.id} value={farm.id}>
                                        {farm.name}
                                    </option>
                                ))}
                            </NativeSelect>
                        </Field>
                    )}
                </div>
            </SectionCard>

            <SectionCard title={`${logs.total} ${logs.total === 1 ? 'entry' : 'entries'}`}>
                {logs.data.length === 0 ? (
                    <EmptyState icon={ScrollText} title="Nothing recorded yet" description="Actions people take show up here." />
                ) : (
                    <ol className="divide-y">
                        {logs.data.map((entry) => (
                            <li key={entry.id} className="flex flex-col gap-1.5 py-3 first:pt-0 last:pb-0">
                                <div className="flex flex-wrap items-center gap-2 text-[12px] text-muted-foreground">
                                    <Badge variant="outline" className="font-mono">
                                        {entry.action}
                                    </Badge>
                                    <time dateTime={entry.created_at}>{dateTime(entry.created_at)}</time>
                                    <span>· {entry.user ?? 'System'}</span>
                                    {entry.farm && farms.length > 0 && <span>· {entry.farm}</span>}
                                    {entry.ip_address && <span className="hidden sm:inline">· {entry.ip_address}</span>}
                                </div>
                                <p className="text-sm">{entry.description}</p>
                                {entry.changes && (
                                    <details className="text-[12px]">
                                        <summary className="cursor-pointer text-muted-foreground">
                                            {Object.keys(entry.changes).length} changed {Object.keys(entry.changes).length === 1 ? 'field' : 'fields'}
                                        </summary>
                                        <dl className="mt-1.5 grid grid-cols-[auto_1fr] gap-x-3 gap-y-1">
                                            {Object.entries(entry.changes).map(([attribute, change]) => (
                                                <div key={attribute} className="contents">
                                                    <dt className="text-muted-foreground capitalize">{label(attribute)}</dt>
                                                    <dd className="tabular-nums">
                                                        <span className="text-muted-foreground line-through">{show(change.from)}</span> → {show(change.to)}
                                                    </dd>
                                                </div>
                                            ))}
                                        </dl>
                                    </details>
                                )}
                            </li>
                        ))}
                    </ol>
                )}

                {logs.last_page > 1 && (
                    <nav className="mt-4 flex items-center justify-between" aria-label="Audit log pages">
                        <Button asChild variant="outline" size="sm" disabled={!logs.prev_page_url}>
                            {logs.prev_page_url ? (
                                <Link href={logs.prev_page_url} preserveScroll>
                                    <ChevronLeft /> Newer
                                </Link>
                            ) : (
                                <span aria-disabled>
                                    <ChevronLeft /> Newer
                                </span>
                            )}
                        </Button>
                        <span className="text-[12px] text-muted-foreground">
                            Page {logs.current_page} of {logs.last_page}
                        </span>
                        <Button asChild variant="outline" size="sm" disabled={!logs.next_page_url}>
                            {logs.next_page_url ? (
                                <Link href={logs.next_page_url} preserveScroll>
                                    Older <ChevronRight />
                                </Link>
                            ) : (
                                <span aria-disabled>
                                    Older <ChevronRight />
                                </span>
                            )}
                        </Button>
                    </nav>
                )}
            </SectionCard>
        </Page>
    );
}
