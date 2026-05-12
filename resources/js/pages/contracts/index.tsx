import { Head, Link, router } from '@inertiajs/react';
import ContractController from '@/actions/App/Http/Controllers/ContractController';
import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
import Heading from '@/components/heading';
import { IndexFilters } from '@/components/index-filters';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import type { Contract, ContractStatus, Paginated } from '@/types';

type Props = {
    contracts: Paginated<Contract>;
    filters: { search: string; status: string };
    statuses: { value: string; label: string }[];
};

const statusStyles: Record<ContractStatus, string> = {
    draft: 'bg-muted text-muted-foreground',
    sent: 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
    partially_signed:
        'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
    fully_signed:
        'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
    void: 'bg-zinc-200 text-zinc-700 line-through dark:bg-zinc-800 dark:text-zinc-400',
};

const statusLabels: Record<ContractStatus, string> = {
    draft: 'Draft',
    sent: 'Sent',
    partially_signed: 'Partially signed',
    fully_signed: 'Fully signed',
    void: 'Void',
};

export default function ContractsIndex({
    contracts,
    filters,
    statuses,
}: Props) {
    return (
        <>
            <Head title="Contracts" />

            <div className="px-4 py-6 space-y-6">
                <Heading
                    title="Contracts"
                    description="Versioned, immutable agreements signed by both sides."
                />

                <IndexFilters
                    action={ContractController.index().url}
                    initialSearch={filters.search}
                    initialStatus={filters.status}
                    statusOptions={statuses}
                    placeholder="Search title or project"
                />

                <div className="border-sidebar-border/70 dark:border-sidebar-border rounded-xl border overflow-hidden">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/40 text-muted-foreground">
                            <tr>
                                <th className="px-4 py-3 text-left font-medium">
                                    Title
                                </th>
                                <th className="px-4 py-3 text-left font-medium">
                                    Project
                                </th>
                                <th className="px-4 py-3 text-left font-medium">
                                    Version
                                </th>
                                <th className="px-4 py-3 text-left font-medium">
                                    Status
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {contracts.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={4}
                                        className="text-muted-foreground px-4 py-10 text-center"
                                    >
                                        No contracts yet. Open a project to
                                        create one.
                                    </td>
                                </tr>
                            ) : (
                                contracts.data.map((c) => (
                                    <tr
                                        key={c.id}
                                        className="border-sidebar-border/40 border-t"
                                    >
                                        <td className="px-4 py-3 font-medium">
                                            <Link
                                                href={
                                                    ContractController.show(
                                                        c.id,
                                                    ).url
                                                }
                                                className="hover:underline"
                                            >
                                                {c.title}
                                            </Link>
                                        </td>
                                        <td className="text-muted-foreground px-4 py-3">
                                            {c.project ? (
                                                <Link
                                                    href={
                                                        ProjectController.show(
                                                            c.project.id,
                                                        ).url
                                                    }
                                                    className="hover:underline"
                                                >
                                                    {c.project.name}
                                                </Link>
                                            ) : (
                                                '—'
                                            )}
                                        </td>
                                        <td className="text-muted-foreground px-4 py-3">
                                            v{c.version}
                                        </td>
                                        <td className="px-4 py-3">
                                            <span
                                                className={`rounded-full px-2 py-0.5 text-xs font-medium ${statusStyles[c.status]}`}
                                            >
                                                {statusLabels[c.status]}
                                            </span>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                {contracts.last_page > 1 && (
                    <div className="text-muted-foreground flex items-center justify-between text-sm">
                        <span>
                            Showing {contracts.from ?? 0}–{contracts.to ?? 0} of{' '}
                            {contracts.total}
                        </span>
                        <div className="flex gap-2">
                            {contracts.links.map((link, idx) => (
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

ContractsIndex.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Contracts', href: ContractController.index() },
    ],
};
