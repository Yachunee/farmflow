import { Monitor, Moon, Sun } from 'lucide-react';

import { Page } from '@/components/page-header';
import { SectionCard } from '@/components/section-card';
import { SettingsTabs } from '@/components/settings-tabs';
import { useAppearance, type Appearance } from '@/hooks/use-appearance';
import { cn } from '@/lib/utils';

const options: { value: Appearance; label: string; icon: typeof Sun }[] = [
    { value: 'light', label: 'Light', icon: Sun },
    { value: 'dark', label: 'Dark', icon: Moon },
    { value: 'system', label: 'Device', icon: Monitor },
];

export default function AppearancePage() {
    const { appearance, updateAppearance } = useAppearance();

    return (
        <Page title="Account settings">
            <SettingsTabs />
            <SectionCard title="Appearance" description="Saved on this device only." className="max-w-2xl">
                <div role="radiogroup" aria-label="Theme" className="grid grid-cols-3 gap-3">
                    {options.map((option) => (
                        <button
                            key={option.value}
                            type="button"
                            role="radio"
                            aria-checked={appearance === option.value}
                            onClick={() => updateAppearance(option.value)}
                            className={cn(
                                'flex flex-col items-center gap-2 rounded-[13px] border p-4 text-sm font-semibold transition-colors',
                                appearance === option.value
                                    ? 'border-primary bg-leaf-soft text-primary'
                                    : 'text-muted-foreground hover:text-foreground',
                            )}
                        >
                            <option.icon className="size-5" />
                            {option.label}
                        </button>
                    ))}
                </div>
            </SectionCard>
        </Page>
    );
}
