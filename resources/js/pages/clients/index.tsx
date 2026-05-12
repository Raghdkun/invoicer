import { Head, Link, router } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import { useState } from 'react';
import ClientController from '@/actions/App/Http/Controllers/ClientController';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { dashboard } from '@/routes';
import type { Client, Paginated } from '@/types';

type Props = {
    clients: Paginated<Client>;
    filters: { search: string };
};

export default function ClientsIndex({ clients, filters }: Props) {
    const [search, setSearch] = useState(filters.search ?? '');

    const submitSearch = (event: React.FormEvent) => {
        event.preventDefault();
        router.get(
            ClientController.index().url,
            { search },
            { preserveState: true, replace: true },
        );
    };

    return (
        <>
            <Head title="Clients" />

            <div className="px-4 py-6 space-y-6">
                <div className="flex items-end justify-between gap-4">
                    <Heading
                        title="Clients"
                        description="People and organizations you bill for projects."
                    />
                    <Button asChild>
                        <Link href={ClientController.create().url}>
                            <Plus className="size-4" /> New client
                        </Link>
                    </Button>
                </div>

                <form
                    onSubmit={submitSearch}
                    className="flex items-center gap-2 max-w-md"
                >
                    <div className="relative flex-1">
                        <Search className="text-muted-foreground pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2" />
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Search name, email, or phone"
                            className="pl-9"
                        />
                    </div>
                    <Button type="submit" variant="secondary">
                        Search
                    </Button>
                </form>

                <div className="border-sidebar-border/70 dark:border-sidebar-border rounded-xl border overflow-hidden">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/40 text-muted-foreground">
                            <tr>
                                <th className="px-4 py-3 text-left font-medium">
                                    Name
                                </th>
                                <th className="px-4 py-3 text-left font-medium">
                                    Email
                                </th>
                                <th className="px-4 py-3 text-left font-medium">
                                    Phone
                                </th>
                                <th className="px-4 py-3 text-right font-medium">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {clients.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={4}
                                        className="text-muted-foreground px-4 py-10 text-center"
                                    >
                                        No clients yet. Create one to start
                                        scoping projects.
                                    </td>
                                </tr>
                            ) : (
                                clients.data.map((client) => (
                                    <tr
                                        key={client.id}
                                        className="border-sidebar-border/40 border-t"
                                    >
                                        <td className="px-4 py-3 font-medium">
                                            <Link
                                                href={
                                                    ClientController.show(
                                                        client.id,
                                                    ).url
                                                }
                                                className="hover:underline"
                                            >
                                                {client.name}
                                            </Link>
                                        </td>
                                        <td className="text-muted-foreground px-4 py-3">
                                            {client.email ?? '—'}
                                        </td>
                                        <td className="text-muted-foreground px-4 py-3">
                                            {client.phone}
                                        </td>
                                        <td className="px-4 py-3 text-right">
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                asChild
                                            >
                                                <Link
                                                    href={
                                                        ClientController.edit(
                                                            client.id,
                                                        ).url
                                                    }
                                                >
                                                    Edit
                                                </Link>
                                            </Button>
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                {clients.last_page > 1 && (
                    <div className="text-muted-foreground flex items-center justify-between text-sm">
                        <span>
                            Showing {clients.from ?? 0}–{clients.to ?? 0} of{' '}
                            {clients.total}
                        </span>
                        <div className="flex gap-2">
                            {clients.links.map((link, idx) => (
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

ClientsIndex.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Clients', href: ClientController.index() },
    ],
};
