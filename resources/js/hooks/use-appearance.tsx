import { useCallback, useState } from 'react';

export type Appearance = 'light' | 'dark' | 'system';

const prefersDark = () =>
    window.matchMedia('(prefers-color-scheme: dark)').matches;

const savedAppearance = (): Appearance => {
    try {
        const saved = localStorage.getItem('appearance');

        return saved === 'light' || saved === 'dark' ? saved : 'system';
    } catch {
        // Storage can be blocked (private mode); fall back to the OS setting.
        return 'system';
    }
};

const applyAppearance = (appearance: Appearance) => {
    const isDark =
        appearance === 'dark' || (appearance === 'system' && prefersDark());

    document.documentElement.classList.toggle('dark', isDark);
};

/** Applies the saved theme; the inline script in app.blade.php does the same before first paint. */
export function initializeTheme() {
    if (typeof window === 'undefined') {
        return;
    }

    applyAppearance(savedAppearance());

    window
        .matchMedia('(prefers-color-scheme: dark)')
        .addEventListener('change', () => applyAppearance(savedAppearance()));
}

export function useAppearance() {
    // Client-only app (no SSR), so the saved value is safe to read on first render.
    const [appearance, setAppearance] = useState<Appearance>(savedAppearance);

    const updateAppearance = useCallback((next: Appearance) => {
        setAppearance(next);
        localStorage.setItem('appearance', next);
        applyAppearance(next);
    }, []);

    const resolved: 'light' | 'dark' =
        appearance === 'system'
            ? typeof window !== 'undefined' && prefersDark()
                ? 'dark'
                : 'light'
            : appearance;

    return { appearance, resolved, updateAppearance };
}
