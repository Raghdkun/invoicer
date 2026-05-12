import type { ReactNode } from 'react';
import AppLogoIcon from '@/components/app-logo-icon';

type Props = {
    title: string;
    subtitle?: string;
    providerName?: string | null;
    children: ReactNode;
};

/**
 * Minimal page chrome for the public client portal. No sidebar, no auth UI —
 * just a small branded header and a centred content column.
 */
export function PortalLayout({
    title,
    subtitle,
    providerName,
    children,
}: Props) {
    return (
        <div className="bg-muted/30 min-h-screen">
            <header className="border-sidebar-border/70 dark:border-sidebar-border bg-background border-b">
                <div className="mx-auto flex max-w-4xl items-center justify-between gap-4 px-6 py-4">
                    <div className="flex items-center gap-3">
                        <AppLogoIcon className="size-7" />
                        <div className="flex flex-col">
                            <span className="text-sm font-semibold leading-tight">
                                {title}
                            </span>
                            {subtitle && (
                                <span className="text-muted-foreground text-xs leading-tight">
                                    {subtitle}
                                </span>
                            )}
                        </div>
                    </div>
                    {providerName && (
                        <div className="text-muted-foreground text-right text-xs">
                            <div className="text-foreground font-medium">
                                {providerName}
                            </div>
                            <div>Shared via Invoicer</div>
                        </div>
                    )}
                </div>
            </header>
            <main className="mx-auto max-w-4xl px-6 py-8">{children}</main>
        </div>
    );
}
