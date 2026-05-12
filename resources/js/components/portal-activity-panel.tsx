import { Activity, PenLine } from 'lucide-react';
import type { PortalAccess } from '@/types';

type Props = {
    accesses: PortalAccess[];
};

/**
 * Compact panel of the most recent client portal accesses. Shows when a
 * magic link was opened, the IP, and whether they signed.
 */
export function PortalActivityPanel({ accesses }: Props) {
    if (accesses.length === 0) {
        return null;
    }

    return (
        <div className="border-sidebar-border/70 dark:border-sidebar-border space-y-2 rounded-xl border p-4">
            <h3 className="text-muted-foreground flex items-center gap-2 text-xs font-medium uppercase tracking-wide">
                <Activity className="size-3.5" /> Portal activity
            </h3>
            <ul className="divide-sidebar-border/40 divide-y text-sm">
                {accesses.map((a) => (
                    <li
                        key={a.id}
                        className="flex items-center justify-between gap-3 py-2"
                    >
                        <div className="flex items-center gap-2">
                            {a.action === 'sign' ? (
                                <PenLine className="size-3.5 text-emerald-600" />
                            ) : (
                                <Activity className="size-3.5 text-muted-foreground" />
                            )}
                            <span className="font-medium capitalize">
                                {a.action === 'sign' ? 'Signed' : 'Viewed'}
                            </span>
                            {a.ip_address && (
                                <span className="text-muted-foreground text-xs">
                                    from {a.ip_address}
                                </span>
                            )}
                        </div>
                        <span className="text-muted-foreground text-xs">
                            {new Date(a.accessed_at).toLocaleString()}
                        </span>
                    </li>
                ))}
            </ul>
        </div>
    );
}
