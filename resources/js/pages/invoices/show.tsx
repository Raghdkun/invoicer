import { Form, Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Download, Send, Trash2 } from 'lucide-react';
import { useState } from 'react';
import InvoiceController from '@/actions/App/Http/Controllers/InvoiceController';
import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
import Heading from '@/components/heading';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { dashboard } from '@/routes';
import type { Invoice, InvoiceStatus, Milestone } from '@/types';

type Props = {
    invoice: Invoice & {
        items: NonNullable<Invoice['items']>;
        milestones: NonNullable<Invoice['milestones']>;
        payments: NonNullable<Invoice['payments']>;
        project: NonNullable<Invoice['project']>;
    };
    paid_amount: number;
    balance: number;
};

const statusStyles: Record<InvoiceStatus, string> = {
    draft: 'bg-muted text-muted-foreground',
    sent: 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
    partial:
        'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
    paid: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
    void: 'bg-zinc-200 text-zinc-700 line-through dark:bg-zinc-800 dark:text-zinc-400',
};

const statusLabels: Record<InvoiceStatus, string> = {
    draft: 'Draft',
    sent: 'Sent',
    partial: 'Partially paid',
    paid: 'Paid',
    void: 'Void',
};

export default function InvoicesShow({ invoice, paid_amount, balance }: Props) {
    const [paymentOpen, setPaymentOpen] = useState(false);

    const fmt = (value: string | number) => {
        const n = typeof value === 'string' ? parseFloat(value) : value;
        return new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency: invoice.currency,
        }).format(n);
    };

    const canRecordPayment =
        invoice.status !== 'draft' && invoice.status !== 'void';
    const canSend = invoice.status === 'draft';
    const canVoid = invoice.status !== 'void';

    return (
        <>
            <Head title={invoice.number} />

            <div className="px-4 py-6 space-y-6 max-w-4xl">
                <div className="flex items-start justify-between gap-4">
                    <div className="flex items-center gap-3">
                        <Button variant="ghost" size="icon" asChild>
                            <Link href={InvoiceController.index().url}>
                                <ArrowLeft className="size-4" />
                            </Link>
                        </Button>
                        <div>
                            <Heading title={invoice.number} variant="small" />
                            <Link
                                href={
                                    ProjectController.show(
                                        invoice.project.id,
                                    ).url
                                }
                                className="text-muted-foreground text-sm underline"
                            >
                                {invoice.project.name}
                            </Link>
                        </div>
                    </div>
                    <div className="flex items-center gap-2">
                        <span
                            className={`rounded-full px-2 py-0.5 text-xs font-medium ${statusStyles[invoice.status]}`}
                        >
                            {statusLabels[invoice.status]}
                        </span>
                        <Button variant="ghost" size="sm" asChild>
                            <a
                                href={`/invoices/${invoice.id}/pdf`}
                                target="_blank"
                                rel="noreferrer"
                            >
                                <Download className="size-3.5" /> PDF
                            </a>
                        </Button>
                        {canSend && (
                            <Form
                                action={`/invoices/${invoice.id}/send`}
                                method="post"
                            >
                                <Button type="submit" size="sm">
                                    <Send className="size-3.5" /> Mark sent
                                </Button>
                            </Form>
                        )}
                        {canRecordPayment && (
                            <Button
                                size="sm"
                                onClick={() => setPaymentOpen(true)}
                            >
                                Record payment
                            </Button>
                        )}
                        {canVoid && (
                            <Form
                                action={`/invoices/${invoice.id}/void`}
                                method="post"
                                onBefore={() =>
                                    confirm(
                                        `Void ${invoice.number}? This cannot be undone.`,
                                    )
                                }
                            >
                                <Button
                                    type="submit"
                                    variant="ghost"
                                    size="sm"
                                    className="text-destructive"
                                >
                                    Void
                                </Button>
                            </Form>
                        )}
                    </div>
                </div>

                <div className="border-sidebar-border/70 dark:border-sidebar-border grid gap-4 rounded-xl border p-6 md:grid-cols-3 text-sm">
                    <Field
                        label="Issue date"
                        value={invoice.issue_date}
                    />
                    <Field
                        label="Due date"
                        value={invoice.due_date ?? '—'}
                    />
                    <Field label="Currency" value={invoice.currency} />
                </div>

                <section className="border-sidebar-border/70 dark:border-sidebar-border rounded-xl border overflow-hidden">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/40 text-muted-foreground">
                            <tr>
                                <th className="px-4 py-3 text-left font-medium">
                                    Item
                                </th>
                                <th className="px-4 py-3 text-right font-medium">
                                    Qty
                                </th>
                                <th className="px-4 py-3 text-right font-medium">
                                    Price
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {invoice.items.map((item) => (
                                <tr
                                    key={item.id}
                                    className="border-sidebar-border/40 border-t align-top"
                                >
                                    <td className="px-4 py-3">
                                        <div className="font-medium">
                                            {item.name_en}{' '}
                                            <span
                                                className="text-muted-foreground"
                                                dir="rtl"
                                                lang="ar"
                                            >
                                                {item.name_ar}
                                            </span>
                                        </div>
                                        {item.description_en && (
                                            <p className="text-muted-foreground mt-1 text-xs">
                                                {item.description_en}
                                            </p>
                                        )}
                                    </td>
                                    <td className="px-4 py-3 text-right tabular-nums">
                                        {item.quantity}
                                    </td>
                                    <td className="px-4 py-3 text-right tabular-nums">
                                        {fmt(item.price)}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                        <tfoot>
                            <tr className="border-sidebar-border/40 border-t">
                                <td
                                    colSpan={2}
                                    className="text-muted-foreground px-4 py-2 text-right"
                                >
                                    Subtotal
                                </td>
                                <td className="px-4 py-2 text-right tabular-nums">
                                    {fmt(invoice.subtotal)}
                                </td>
                            </tr>
                            {parseFloat(invoice.discount_amount) > 0 && (
                                <tr>
                                    <td
                                        colSpan={2}
                                        className="text-muted-foreground px-4 py-2 text-right"
                                    >
                                        Discount
                                        {invoice.discount_label
                                            ? ` (${invoice.discount_label})`
                                            : ''}
                                    </td>
                                    <td className="px-4 py-2 text-right tabular-nums">
                                        − {fmt(invoice.discount_amount)}
                                    </td>
                                </tr>
                            )}
                            <tr className="border-sidebar-border/40 border-t bg-muted/20 font-semibold">
                                <td colSpan={2} className="px-4 py-3 text-right">
                                    Total
                                </td>
                                <td className="px-4 py-3 text-right tabular-nums">
                                    {fmt(invoice.total)}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </section>

                {invoice.milestones.length > 0 && (
                    <section className="space-y-2">
                        <h3 className="font-medium">Milestones</h3>
                        <div className="border-sidebar-border/70 dark:border-sidebar-border divide-sidebar-border/40 divide-y rounded-xl border">
                            {invoice.milestones.map((m) => (
                                <div
                                    key={m.id}
                                    className="flex items-center justify-between gap-4 px-4 py-3 text-sm"
                                >
                                    <div>
                                        <p className="font-medium">{m.name}</p>
                                        {m.due_date && (
                                            <p className="text-muted-foreground text-xs">
                                                Due {m.due_date}
                                            </p>
                                        )}
                                    </div>
                                    <div className="flex items-center gap-3">
                                        <MilestoneStatusBadge status={m.status} />
                                        <span className="tabular-nums">
                                            {fmt(m.amount)}
                                        </span>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </section>
                )}

                <section className="space-y-2">
                    <h3 className="font-medium">Payments</h3>
                    {invoice.payments.length === 0 ? (
                        <p className="text-muted-foreground text-sm">
                            No payments recorded yet.
                        </p>
                    ) : (
                        <div className="border-sidebar-border/70 dark:border-sidebar-border divide-sidebar-border/40 divide-y rounded-xl border">
                            {invoice.payments.map((p) => (
                                <div
                                    key={p.id}
                                    className="flex items-center justify-between gap-4 px-4 py-3 text-sm"
                                >
                                    <div>
                                        <p className="font-medium tabular-nums">
                                            {fmt(p.amount)}
                                        </p>
                                        <p className="text-muted-foreground text-xs">
                                            {new Date(p.paid_at).toLocaleString()}
                                            {p.method ? ` · ${p.method}` : ''}
                                            {p.reference
                                                ? ` · ${p.reference}`
                                                : ''}
                                        </p>
                                    </div>
                                    <Form
                                        action={`/invoices/${invoice.id}/payments/${p.id}`}
                                        method="delete"
                                        onBefore={() =>
                                            confirm('Remove this payment?')
                                        }
                                    >
                                        <Button
                                            type="submit"
                                            variant="ghost"
                                            size="icon"
                                            className="text-destructive"
                                        >
                                            <Trash2 className="size-3.5" />
                                        </Button>
                                    </Form>
                                </div>
                            ))}
                        </div>
                    )}
                    <div className="text-muted-foreground flex justify-end gap-6 pt-2 text-sm tabular-nums">
                        <span>Paid: {fmt(paid_amount)}</span>
                        <span className="font-semibold text-foreground">
                            Balance: {fmt(balance)}
                        </span>
                    </div>
                </section>

                {invoice.notes && (
                    <section>
                        <h3 className="font-medium">Notes</h3>
                        <p className="text-muted-foreground mt-1 whitespace-pre-line text-sm">
                            {invoice.notes}
                        </p>
                    </section>
                )}
            </div>

            <Dialog open={paymentOpen} onOpenChange={setPaymentOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Record payment</DialogTitle>
                        <DialogDescription>
                            Logs a payment against this invoice. If you pick a
                            milestone, it will be marked paid.
                        </DialogDescription>
                    </DialogHeader>
                    <Form
                        action={`/invoices/${invoice.id}/payments`}
                        method="post"
                        onSuccess={() => {
                            setPaymentOpen(false);
                            router.reload({ only: ['invoice', 'paid_amount', 'balance'] });
                        }}
                        options={{ preserveScroll: true }}
                        className="space-y-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="amount">Amount</Label>
                                    <Input
                                        id="amount"
                                        name="amount"
                                        type="number"
                                        step="0.01"
                                        min={0.01}
                                        required
                                        defaultValue={balance > 0 ? balance.toFixed(2) : ''}
                                    />
                                    <InputError message={errors.amount} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="paid_at">Paid at</Label>
                                    <Input
                                        id="paid_at"
                                        name="paid_at"
                                        type="datetime-local"
                                        required
                                        defaultValue={new Date()
                                            .toISOString()
                                            .slice(0, 16)}
                                    />
                                    <InputError message={errors.paid_at} />
                                </div>
                                {invoice.milestones.length > 0 && (
                                    <MilestonePicker
                                        milestones={invoice.milestones}
                                    />
                                )}
                                <div className="grid gap-2 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="method">Method</Label>
                                        <Input
                                            id="method"
                                            name="method"
                                            placeholder="Wire, cash, card…"
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="reference">
                                            Reference
                                        </Label>
                                        <Input
                                            id="reference"
                                            name="reference"
                                            placeholder="Tx ID, check #"
                                        />
                                    </div>
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="notes">Notes</Label>
                                    <Textarea
                                        id="notes"
                                        name="notes"
                                        rows={2}
                                    />
                                </div>
                                <DialogFooter>
                                    <DialogClose asChild>
                                        <Button variant="ghost" type="button">
                                            Cancel
                                        </Button>
                                    </DialogClose>
                                    <Button disabled={processing}>
                                        Record
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>
        </>
    );
}

function MilestonePicker({ milestones }: { milestones: Milestone[] }) {
    const [value, setValue] = useState<string>('none');
    return (
        <div className="grid gap-2">
            <Label htmlFor="milestone_id">Milestone</Label>
            <input
                type="hidden"
                name="milestone_id"
                value={value === 'none' ? '' : value}
            />
            <Select value={value} onValueChange={setValue}>
                <SelectTrigger className="w-full">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    <SelectItem value="none">No milestone</SelectItem>
                    {milestones.map((m) => (
                        <SelectItem key={m.id} value={String(m.id)}>
                            {m.name}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </div>
    );
}

function Field({ label, value }: { label: string; value: React.ReactNode }) {
    return (
        <div>
            <p className="text-muted-foreground text-xs uppercase tracking-wide">
                {label}
            </p>
            <p className="mt-1">{value}</p>
        </div>
    );
}

function MilestoneStatusBadge({ status }: { status: Milestone['status'] }) {
    const cls =
        status === 'paid'
            ? 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300'
            : 'bg-muted text-muted-foreground';
    return (
        <span
            className={`rounded-full px-2 py-0.5 text-xs font-medium ${cls}`}
        >
            {status === 'paid' ? 'Paid' : 'Pending'}
        </span>
    );
}

InvoicesShow.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Invoices', href: InvoiceController.index() },
    ],
};
