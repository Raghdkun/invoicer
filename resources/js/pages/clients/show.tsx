import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft, Pencil, Trash2 } from 'lucide-react';
import ClientController from '@/actions/App/Http/Controllers/ClientController';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import type { Client } from '@/types';

type Props = { client: Client };

export default function ClientsShow({ client }: Props) {
    return (
        <>
            <Head title={client.name} />

            <div className="px-4 py-6 space-y-6 max-w-3xl">
                <div className="flex items-start justify-between gap-4">
                    <div className="flex items-center gap-3">
                        <Button variant="ghost" size="icon" asChild>
                            <Link href={ClientController.index().url}>
                                <ArrowLeft className="size-4" />
                            </Link>
                        </Button>
                        <Heading
                            title={client.name}
                            description="Client details and contact info."
                        />
                    </div>
                    <div className="flex gap-2">
                        <Button asChild>
                            <Link href={ClientController.edit(client.id).url}>
                                <Pencil className="size-4" /> Edit
                            </Link>
                        </Button>
                        <Form
                            {...ClientController.destroy.form(client.id)}
                            options={{ preserveScroll: false }}
                            onBefore={() =>
                                confirm(
                                    `Delete ${client.name}? This cannot be undone.`,
                                )
                            }
                        >
                            <Button
                                type="submit"
                                variant="destructive"
                                size="default"
                            >
                                <Trash2 className="size-4" /> Delete
                            </Button>
                        </Form>
                    </div>
                </div>

                <div className="border-sidebar-border/70 dark:border-sidebar-border grid gap-6 rounded-xl border p-6 md:grid-cols-2">
                    <Detail label="Phone" value={client.phone} />
                    <Detail label="Email" value={client.email ?? '—'} />
                    <Detail
                        label="Address"
                        value={client.address ?? '—'}
                        full
                    />
                    {client.notes && (
                        <Detail
                            label="Internal notes"
                            value={client.notes}
                            full
                        />
                    )}
                </div>
            </div>
        </>
    );
}

function Detail({
    label,
    value,
    full,
}: {
    label: string;
    value: string;
    full?: boolean;
}) {
    return (
        <div className={full ? 'md:col-span-2' : undefined}>
            <p className="text-muted-foreground text-xs uppercase tracking-wide">
                {label}
            </p>
            <p className="mt-1 whitespace-pre-line">{value}</p>
        </div>
    );
}

ClientsShow.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Clients', href: ClientController.index() },
    ],
};
