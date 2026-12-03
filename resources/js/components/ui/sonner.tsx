import { Toaster as Sonner, type ToasterProps } from 'sonner';

import { useAppearance } from '@/hooks/use-appearance';

const Toaster = (props: ToasterProps) => {
    const { appearance } = useAppearance();

    return <Sonner theme={appearance} className="toaster group" {...props} />;
};

export { Toaster };
