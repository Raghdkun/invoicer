import { Head, Link } from '@inertiajs/react';
import {
    Briefcase,
    DollarSign,
    FileSignature,
    FileText,
    TrendingUp,
    Users,
} from 'lucide-react';
import ContractController from '@/actions/App/Http/Controllers/ContractController';
import InvoiceController from '@/actions/App/Http/Controllers/InvoiceController';
import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
import { dashboard } from '@/routes';
import type {
    Contract,
    ContractStatus,
    Invoice,
    InvoiceStatus,
} from '@/types';

type Kpis = {
    outstanding_balance: number;
    paid_this_month: number;
    active_projects: number;
    clients: number;
    pending_contracts: number;
    draft_invoices: number;
};

type RecentInvoice = Pick<
    Invoice,
    'id' | 'number' | 'status' | 'currency' | 'total' | 'issue_date'
> & {
    project?: { id: number; name: string } | null;
};

type RecentContract = Pick<
    Contract,
    'id' | 'title' | 'status' | 'version' | 'created_at'
> & {
    project?: { id: number; name: string } | null;
};

type Props = {
    kpis: Kpis;
    recent_invoices: RecentInvoice[];
    recent_contracts: RecentContract[];
};

const invoiceStatusStyles: Record<InvoiceStatus, string> = {
    draft: 'bg-muted text-muted-foreground',
    sent: 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
    partial:
        'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
    paid: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
    void: 'bg-zinc-200 text-zinc-700 line-through dark:bg-zinc-800 dark:text-zinc-400',
};

const contractStatusStyles: Record<ContractStatus, string> = {
    draft: 'bg-muted text-muted-foreground',
    sent: 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
    partially_signed:
        'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
    fully_signed:
        'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
    void: 'bg-zinc-200 text-zinc-700 line-through dark:bg-zinc-800 dark:text-zinc-400',
};

export default function Dashboard({
    kpis,
    recent_invoices,
    recent_contracts,
}: Props) {
    const fmtUsd = (n: number) =>
        new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency: 'USD',
        }).format(n);

    const fmtInvoice = (inv: RecentInvoice) =>
        new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency: inv.currency,
        }).format(parseFloat(inv.total));

    return (
        <>
            <Head title="Dashboard" />

            <div className="p-4 space-y-6">
                <section className="grid gap-4 md:grid-cols-3">
                    <KpiCard
                        icon={DollarSign}
                        label="Outstanding balance"
                        value={fmtUsd(kpis.outstanding_balance)}
                        sublabel="Unpaid portion of sent invoices"
                    />
                    <KpiCard
                        icon={TrendingUp}
                        label="Paid this month"
                        value={fmtUsd(kpis.paid_this_month)}
                    />
                    <KpiCard
                        icon={FileText}
                        label="Draft invoices"
                        value={kpis.draft_invoices.toString()}
                        sublabel="Editable, not yet sent"
                    />
                    <KpiCard
                        icon={Briefcase}
                        label="Projects"
                        value={kpis.active_projects.toString()}
                    />
                    <KpiCard
                        icon={Users}
                        label="Clients"
                        value={kpis.clients.toString()}
                    />
                    <KpiCard
                        icon={FileSignature}
                        label="Pending contracts"
                        value={kpis.pending_contracts.toString()}
                        sublabel="Sent or partially signed"
                    />
                </section>

                <section className="grid gap-4 lg:grid-cols-2">
                    <Panel
                        title="Recent invoices"
                        seeAllHref={InvoiceController.index().url}
                    >
                        {recent_invoices.length === 0 ? (
                            <Empty>No invoices yet.</Empty>
                        ) : (
                            <ul className="divide-sidebar-border/40 divide-y">
                                {recent_invoices.map((inv) => (
                                    <li key={inv.id} className="px-4 py-3">
                                        <Link
                                            href={
                                                InvoiceController.show(inv.id)
                                                    .url
                                            }
                                            className="flex items-center justify-between gap-3 hover:underline"
                                        >
                                            <div className="flex flex-col">
                                                <span className="font-medium">
                                                    {inv.number}
                                                </span>
                                                <span className="text-muted-foreground text-xs">
                                                    {inv.project?.name ?? '—'} ·{' '}
                                                    {inv.issue_date}
                                                </span>
                                            </div>
                                            <div className="flex items-center gap-3">
                                                <span
                                                    className={`rounded-full px-2 py-0.5 text-xs font-medium ${invoiceStatusStyles[inv.status]}`}
                                                >
                                                    {inv.status}
                                                </span>
                                                <span className="tabular-nums text-sm">
                                                    {fmtInvoice(inv)}
                                                </span>
                                            </div>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>

                    <Panel
                        title="Recent contracts"
                        seeAllHref={ContractController.index().url}
                    >
                        {recent_contracts.length === 0 ? (
                            <Empty>No contracts yet.</Empty>
                        ) : (
                            <ul className="divide-sidebar-border/40 divide-y">
                                {recent_contracts.map((c) => (
                                    <li key={c.id} className="px-4 py-3">
                                        <Link
                                            href={
                                                ContractController.show(c.id)
                                                    .url
                                            }
                                            className="flex items-center justify-between gap-3 hover:underline"
                                        >
                                            <div className="flex flex-col">
                                                <span className="font-medium">
                                                    {c.title}{' '}
                                                    <span className="text-muted-foreground">
                                                        v{c.version}
                                                    </span>
                                                </span>
                                                <span className="text-muted-foreground text-xs">
                                                    {c.project?.name ?? '—'} ·{' '}
                                                    {new Date(
                                                        c.created_at,
                                                    ).toLocaleDateString()}
                                                </span>
                                            </div>
                                            <span
                                                className={`rounded-full px-2 py-0.5 text-xs font-medium ${contractStatusStyles[c.status]}`}
                                            >
                                                {c.status.replace('_', ' ')}
                                            </span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>
                </section>

                <section className="grid gap-3 md:grid-cols-3">
                    <Link
                        href={ProjectController.create().url}
                        className="border-sidebar-border/70 dark:border-sidebar-border hover:bg-muted/40 rounded-xl border bg-background px-4 py-3 transition-colors"
                    >
                        <div className="flex items-center gap-2">
                            <Briefcase className="size-4" />
                            <span className="font-medium">New project</span>
                        </div>
                        <p className="text-muted-foreground mt-1 text-xs">
                            Set up scope and pricing.
                        </p>
                    </Link>
                    <Link
                        href={InvoiceController.index().url}
                        className="border-sidebar-border/70 dark:border-sidebar-border hover:bg-muted/40 rounded-xl border bg-background px-4 py-3 transition-colors"
                    >
                        <div className="flex items-center gap-2">
                            <FileText className="size-4" />
                            <span className="font-medium">All invoices</span>
                        </div>
                        <p className="text-muted-foreground mt-1 text-xs">
                            Search and filter by status.
                        </p>
                    </Link>
                    <Link
                        href={ContractController.index().url}
                        className="border-sidebar-border/70 dark:border-sidebar-border hover:bg-muted/40 rounded-xl border bg-background px-4 py-3 transition-colors"
                    >
                        <div className="flex items-center gap-2">
                            <FileSignature className="size-4" />
                            <span className="font-medium">All contracts</span>
                        </div>
                        <p className="text-muted-foreground mt-1 text-xs">
                            Track signatures and status.
                        </p>
                    </Link>
                </section>
            </div>
        </>
    );
}

function KpiCard({
    icon: Icon,
    label,
    value,
    sublabel,
}: {
    icon: typeof DollarSign;
    label: string;
    value: string;
    sublabel?: string;
}) {
    return (
        <div className="border-sidebar-border/70 dark:border-sidebar-border bg-background rounded-xl border px-4 py-3">
            <div className="flex items-center justify-between">
                <span className="text-muted-foreground text-xs uppercase tracking-wide font-medium">
                    {label}
                </span>
                <Icon className="text-muted-foreground size-4" />
            </div>
            <div className="mt-2 text-xl font-semibold tabular-nums">
                {value}
            </div>
            {sublabel && (
                <p className="text-muted-foreground mt-1 text-xs">
                    {sublabel}
                </p>
            )}
        </div>
    );
}

function Panel({
    title,
    seeAllHref,
    children,
}: {
    title: string;
    seeAllHref: string;
    children: React.ReactNode;
}) {
    return (
        <div className="border-sidebar-border/70 dark:border-sidebar-border bg-background overflow-hidden rounded-xl border">
            <header className="border-sidebar-border/40 flex items-center justify-between border-b px-4 py-3">
                <h2 className="font-medium">{title}</h2>
                <Link
                    href={seeAllHref}
                    className="text-muted-foreground text-xs hover:underline"
                >
                    See all →
                </Link>
            </header>
            {children}
        </div>
    );
}

function Empty({ children }: { children: React.ReactNode }) {
    return (
        <p className="text-muted-foreground px-4 py-10 text-center text-sm">
            {children}
        </p>
    );
}

Dashboard.layout = {
    breadcrumbs: [
        {
            title: 'Dashboard',
            href: dashboard(),
        },
    ],
};
