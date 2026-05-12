import { Head, Link, router } from '@inertiajs/react';
import InvoiceController from '@/actions/App/Http/Controllers/InvoiceController';
import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
import Heading from '@/components/heading';
import { IndexFilters } from '@/components/index-filters';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import type { Invoice, InvoiceStatus, Paginated } from '@/types';

type Props = {
    invoices: Paginated<Invoice>;
    filters: { search: string; status: string };
    statuses: { value: string; label: string }[];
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
    partial: 'Partial',
    paid: 'Paid',
    void: 'Void',
};

export default function InvoicesIndex({ invoices, filters, statuses }: Props) {
    return (
        <>
            <Head title="Invoices" />

            <div className="px-4 py-6 space-y-6">
                <Heading
                    title="Invoices"
                    description="Generated from project scopes. Drafts can be edited; sent invoices are immutable."
                />

                <IndexFilters
                    action={InvoiceController.index().url}
                    initialSearch={filters.search}
                    initialStatus={filters.status}
                    statusOptions={statuses}
                    placeholder="Search number or project"
                />

                <div className="border-sidebar-border/70 dark:border-sidebar-border rounded-xl border overflow-hidden">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/40 text-muted-foreground">
                            <tr>
                                <th className="px-4 py-3 text-left font-medium">
                                    Number
                                </th>
                                <th className="px-4 py-3 text-left font-medium">
                                    Project
                                </th>
                                <th className="px-4 py-3 text-left font-medium">
                                    Issue date
                                </th>
                                <th className="px-4 py-3 text-left font-medium">
                                    Status
                                </th>
                                <th className="px-4 py-3 text-right font-medium">
                                    Total
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {invoices.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="text-muted-foreground px-4 py-10 text-center"
                                    >
                                        No invoices yet. Open a project to
                                        generate one.
                                    </td>
                                </tr>
                            ) : (
                                invoices.data.map((invoice) => (
                                    <tr
                                        key={invoice.id}
                                        className="border-sidebar-border/40 border-t"
                                    >
                                        <td className="px-4 py-3 font-medium">
                                            <Link
                                                href={
                                                    InvoiceController.show(
                                                        invoice.id,
                                                    ).url
                                                }
                                                className="hover:underline"
                                            >
                                                {invoice.number}
                                            </Link>
                                        </td>
                                        <td className="text-muted-foreground px-4 py-3">
                                            {invoice.project ? (
                                                <Link
                                                    href={
                                                        ProjectController.show(
                                                            invoice.project.id,
                                                        ).url
                                                    }
                                                    className="hover:underline"
                                                >
                                                    {invoice.project.name}
                                                </Link>
                                            ) : (
                                                '—'
                                            )}
                                        </td>
                                        <td className="text-muted-foreground px-4 py-3">
                                            {invoice.issue_date}
                                        </td>
                                        <td className="px-4 py-3">
                                            <span
                                                className={`rounded-full px-2 py-0.5 text-xs font-medium ${statusStyles[invoice.status]}`}
                                            >
                                                {statusLabels[invoice.status]}
                                            </span>
                                        </td>
                                        <td className="px-4 py-3 text-right tabular-nums">
                                            {formatMoney(
                                                invoice.total,
                                                invoice.currency,
                                            )}
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                {invoices.last_page > 1 && (
                    <div className="text-muted-foreground flex items-center justify-between text-sm">
                        <span>
                            Showing {invoices.from ?? 0}–{invoices.to ?? 0} of{' '}
                            {invoices.total}
                        </span>
                        <div className="flex gap-2">
                            {invoices.links.map((link, idx) => (
                                <Button
                                    key={idx}
                                    variant={link.active ? 'default' : 'ghost'}
                                    size="sm"
                                    disabled={!link.url}
                                    onClick={() =>
                                        link.url && router.visit(link.url)
                                    }
                                    dangerouslySetInnerHTML={{
                                        __html: link.label,
                                    }}
                                />
                            ))}
                        </div>
                    </div>
                )}
            </div>
        </>
    );
}

function formatMoney(value: string | number, currency: string) {
    const n = typeof value === 'string' ? parseFloat(value) : value;
    return new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency,
    }).format(n);
}

InvoicesIndex.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Invoices', href: InvoiceController.index() },
    ],
};
