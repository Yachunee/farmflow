import { Link } from '@inertiajs/react';
import { CheckCircle2, Circle } from 'lucide-react';

import { SectionCard } from '@/components/section-card';
import farm from '@/routes/farm';

export type SetupStep = {
    key: string;
    label: string;
    hint: string;
    done: boolean;
    owner: 'farm' | 'admin' | 'device' | 'system';
};

/** Where each farm-owned step is done. */
const stepLink: Record<string, string> = {
    profile: farm.profile.edit.url(),
    zones: farm.locations.create.url(),
    crops: farm.locations.index.url(),
    forecast: farm.weather.index.url(),
    irrigation: farm.locations.index.url(),
};

/** Getting-started checklist; hidden once every step is done. */
export function SetupChecklist({ steps }: { steps: SetupStep[] }) {
    const done = steps.filter((step) => step.done).length;

    if (steps.length === 0 || done === steps.length) {
        return null;
    }

    const next = steps.find((step) => !step.done);

    return (
        <SectionCard title="Finish setting up your farm" description={`${done} of ${steps.length} steps done.`}>
            <div
                className="mb-4 h-2 overflow-hidden rounded-full bg-muted"
                role="progressbar"
                aria-valuemin={0}
                aria-valuemax={steps.length}
                aria-valuenow={done}
                aria-label="Setup progress"
            >
                <div className="h-full rounded-full bg-primary transition-[width]" style={{ width: `${(done / steps.length) * 100}%` }} />
            </div>
            <ol className="grid gap-2 md:grid-cols-2">
                {steps.map((step) => {
                    const href = stepLink[step.key];
                    const Icon = step.done ? CheckCircle2 : Circle;

                    return (
                        <li
                            key={step.key}
                            className={`flex items-start gap-3 rounded-[12px] border p-3 ${step === next ? 'border-primary' : ''}`}
                        >
                            <Icon className={`mt-0.5 size-5 shrink-0 ${step.done ? 'text-primary' : 'text-muted-foreground'}`} aria-hidden />
                            <div className="min-w-0">
                                <p className={`text-sm font-semibold ${step.done ? 'text-muted-foreground line-through' : ''}`}>
                                    {!step.done && href && step.owner === 'farm' ? (
                                        <Link href={href} className="underline-offset-2 hover:underline">
                                            {step.label}
                                        </Link>
                                    ) : (
                                        step.label
                                    )}
                                    <span className="sr-only">{step.done ? ' (done)' : ' (to do)'}</span>
                                </p>
                                {!step.done && <p className="text-[12px] text-muted-foreground">{step.hint}</p>}
                            </div>
                        </li>
                    );
                })}
            </ol>
        </SectionCard>
    );
}
