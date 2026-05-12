import { Form } from '@inertiajs/react';
import { useMemo, useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { Adjustment } from '@/types';

type Props = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    projectId: number;
    currency: string;
    /** Only proposed adjustments are billable. */
    adjustments: Adjustment[];
};

export function AdjustmentInvoiceDialog({
    open,
    onOpenChange,
    projectId,
    currency,
    adjustments,
}: Props) {
    const [selected, setSelected] = useState<Set<number>>(
        new Set(adjustments.map((a) => a.id)),
    );

    const toggle = (id: number) =>
        setSelected((s) => {
            const next = new Set(s);
            if (next.has(id)) next.delete(id);
            else next.add(id);
            return next;
        });

    const fmt = (n: number) =>
        new Intl.NumberFormat('en-US', { style: 'currency', currency }).format(
            n,
        );

    const subtotal = useMemo(() => {
        return adjustments
            .filter((a) => selected.has(a.id))
            .reduce((sum, a) => sum + parseFloat(a.price), 0);
    }, [adjustments, selected]);

    const total = Math.max(0, subtotal);

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>Bill these adjustments</DialogTitle>
                    <DialogDescription>
                        Creates a new adjustment-type invoice from selected
                        proposed adjustments. Negative net subtotals are
                        clamped to zero (you can still document them for
                        reference but won't be billed).
                    </DialogDescription>
                </DialogHeader>

                <Form
                    action={`/projects/${projectId}/adjustment-invoices`}
                    method="post"
                    onSuccess={() => onOpenChange(false)}
                    options={{ preserveScroll: false }}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            {Object.entries(selected).length === 0 && null}

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="issue_date">
                                        Issue date
                                    </Label>
                                    <Input
                                        id="issue_date"
                                        name="issue_date"
                                        type="date"
                                        required
                                        defaultValue={
                                            new Date()
                                                .toISOString()
                                                .slice(0, 10)
                                        }
                                    />
                                    <InputError message={errors.issue_date} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="due_date">
                                        Due date (optional)
                                    </Label>
                                    <Input
                                        id="due_date"
                                        name="due_date"
                                        type="date"
                                    />
                                </div>
                            </div>

                            <div className="border-sidebar-border/70 dark:border-sidebar-border rounded-md border">
                                {adjustments.length === 0 ? (
                                    <p className="text-muted-foreground px-3 py-6 text-sm text-center">
                                        No proposed adjustments to bill.
                                    </p>
                                ) : (
                                    adjustments.map((a) => (
                                        <label
                                            key={a.id}
                                            className="border-sidebar-border/40 flex cursor-pointer items-center justify-between gap-3 border-b px-3 py-2 text-sm last:border-b-0 hover:bg-muted/20"
                                        >
                                            <div className="flex items-center gap-2">
                                                <input
                                                    type="checkbox"
                                                    name="adjustment_ids[]"
                                                    value={a.id}
                                                    checked={selected.has(
                                                        a.id,
                                                    )}
                                                    onChange={() => toggle(a.id)}
                                                    className="size-4"
                                                />
                                                <span>{a.name_en}</span>
                                                <span
                                                    className="text-muted-foreground"
                                                    dir="rtl"
                                                    lang="ar"
                                                >
                                                    {a.name_ar}
                                                </span>
                                                <KindBadge kind={a.kind} />
                                            </div>
                                            <span className="tabular-nums">
                                                {fmt(parseFloat(a.price))}
                                            </span>
                                        </label>
                                    ))
                                )}
                            </div>
                            <InputError message={errors.adjustment_ids} />

                            <div className="grid gap-2">
                                <Label htmlFor="notes">Notes</Label>
                                <Textarea id="notes" name="notes" rows={2} />
                            </div>

                            <div className="border-sidebar-border/70 dark:border-sidebar-border rounded-md border bg-muted/20 p-3">
                                <div className="text-muted-foreground flex justify-between text-sm">
                                    <span>Subtotal</span>
                                    <span className="tabular-nums">
                                        {fmt(subtotal)}
                                    </span>
                                </div>
                                <div className="mt-1 flex justify-between font-semibold">
                                    <span>Total (billable)</span>
                                    <span className="tabular-nums">
                                        {fmt(total)}
                                    </span>
                                </div>
                            </div>

                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button variant="ghost" type="button">
                                        Cancel
                                    </Button>
                                </DialogClose>
                                <Button
                                    disabled={processing || selected.size === 0}
                                >
                                    Create draft invoice
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

function KindBadge({ kind }: { kind: Adjustment['kind'] }) {
    const styles: Record<Adjustment['kind'], string> = {
        add: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
        modify: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
        remove: 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300',
    };
    return (
        <span
            className={`rounded-full px-1.5 py-0.5 text-[10px] font-medium uppercase tracking-wider ${styles[kind]}`}
        >
            {kind}
        </span>
    );
}
