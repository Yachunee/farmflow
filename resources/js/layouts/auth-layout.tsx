import { Head } from '@inertiajs/react';
import { Droplets, LineChart, Radio } from 'lucide-react';
import type { ReactNode } from 'react';

import { AppLogoIcon } from '@/components/app-logo';

const features = [
    { icon: Radio, title: 'Live field sensors', text: 'Soil moisture from every zone, read by one ESP32 controller.' },
    { icon: Droplets, title: 'Smarter watering', text: 'Per-crop thresholds and weather-aware irrigation.' },
    { icon: LineChart, title: 'Clear history', text: 'Moisture trends and watering logs for each zone.' },
];

/**
 * Capstone botanical sign-in: forest gradient hero on the left, glass card on the right.
 * On phones the hero collapses to a short header above the card.
 */
export default function AuthLayout({
    title,
    description,
    children,
}: {
    title: string;
    description?: string;
    children: ReactNode;
}) {
    return (
        <div className="bg-botanical relative min-h-svh overflow-hidden text-white">
            <Head title={title} />
            <div
                aria-hidden
                className="pointer-events-none absolute -top-24 -right-24 size-[420px] rounded-full border border-white/10 motion-safe:animate-[spin_60s_linear_infinite]"
            />
            <div
                aria-hidden
                className="pointer-events-none absolute bottom-[-120px] left-[-80px] size-[320px] rounded-[100%_0_100%_0] bg-[#58a96a]/15 blur-2xl"
            />

            <div className="relative mx-auto grid min-h-svh w-full max-w-6xl items-center gap-8 px-5 py-8 md:px-10 lg:grid-cols-[1fr_0.9fr] lg:gap-16">
                <section className="lg:pr-4">
                    <div className="flex items-center gap-3">
                        <AppLogoIcon className="size-11 rounded-[15px]" />
                        <div className="leading-tight">
                            <p className="text-lg font-extrabold tracking-[0.08em]">FARM FLOW</p>
                            <p className="text-[10px] tracking-[0.2em] text-white/60">SMART AGRICULTURE</p>
                        </div>
                    </div>
                    <h1 className="mt-8 hidden text-[clamp(2.5rem,5vw,4rem)] leading-[1.05] font-bold tracking-tight lg:block">
                        Grow more with <span className="text-[#b9f47e]">every drop.</span>
                    </h1>
                    <p className="mt-4 hidden max-w-md text-[15px] leading-relaxed text-white/70 lg:block">
                        Monitor soil moisture, crop zones and your irrigation controller from anywhere.
                    </p>
                    <ul className="mt-10 hidden gap-5 lg:grid">
                        {features.map((feature) => (
                            <li key={feature.title} className="flex gap-4">
                                <span className="flex size-11 shrink-0 items-center justify-center rounded-[14px] border border-white/15 bg-white/10">
                                    <feature.icon className="size-5 text-[#b9f47e]" />
                                </span>
                                <span>
                                    <span className="block text-sm font-semibold">{feature.title}</span>
                                    <span className="block text-[13px] text-white/65">{feature.text}</span>
                                </span>
                            </li>
                        ))}
                    </ul>
                </section>

                <section className="w-full rounded-[28px] bg-[linear-gradient(145deg,rgb(240_255_237/0.97),rgb(218_247_218/0.92))] p-7 text-[#123d29] shadow-[0_30px_80px_rgb(0_0_0/0.35)] backdrop-blur-xl sm:p-10 dark:bg-[linear-gradient(145deg,rgb(28_42_32/0.96),rgb(17_27_20/0.94))] dark:text-[#e4eee3]">
                    <p className="text-[10px] font-bold tracking-[0.2em] text-[#287a43] uppercase dark:text-[#7cc58a]">
                        Administrator access
                    </p>
                    <h2 className="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">{title}</h2>
                    {description && (
                        <p className="mt-2 text-sm text-[#4f6a55] dark:text-[#a2b2a3]">{description}</p>
                    )}
                    <div className="mt-7">{children}</div>
                </section>
            </div>
        </div>
    );
}
