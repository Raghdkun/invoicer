import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
import { CurrencySelect } from '@/components/currency-select';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { dashboard } from '@/routes';
import type { ClientSummary } from '@/types';

type Props = {
    clients: ClientSummary[];
};

export default function ProjectsCreate({ clients }: Props) {
    return (
        <>
            <Head title="New project" />

            <div className="px-4 py-6 space-y-6 max-w-2xl">
                <div className="flex items-center gap-3">
                    <Button variant="ghost" size="icon" asChild>
                        <Link href={ProjectController.index().url}>
                            <ArrowLeft className="size-4" />
                        </Link>
                    </Button>
                    <Heading
                        title="New project"
                        description="Set up a project to scope categories and features."
                    />
                </div>

                <Form
                    {...ProjectController.store.form()}
                    options={{ preserveScroll: true }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Project name</Label>
                                <Input id="name" name="name" required />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="description">Description</Label>
                                <Textarea
                                    id="description"
                                    name="description"
                                    rows={3}
                                />
                                <InputError message={errors.description} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="github_url">GitHub repo</Label>
                                <Input
                                    id="github_url"
                                    name="github_url"
                                    type="url"
                                    placeholder="https://github.com/owner/repo"
                                />
                                <InputError message={errors.github_url} />
                            </div>

                            <div className="grid gap-2 max-w-xs">
                                <Label htmlFor="currency">Currency</Label>
                                <CurrencySelect defaultValue="USD" />
                                <InputError message={errors.currency} />
                            </div>

                            <div className="grid gap-2">
                                <Label>Clients</Label>
                                {clients.length === 0 ? (
                                    <p className="text-muted-foreground text-sm">
                                        No clients yet —{' '}
                                        <Link
                                            href="/clients/create"
                                            className="underline"
                                        >
                                            create one first
                                        </Link>
                                        .
                                    </p>
                                ) : (
                                    <div className="border-sidebar-border/70 dark:border-sidebar-border space-y-2 rounded-md border p-3">
                                        {clients.map((client) => (
                                            <label
                                                key={client.id}
                                                className="flex items-center gap-2 cursor-pointer text-sm"
                                            >
                                                <input
                                                    type="checkbox"
                                                    name="client_ids[]"
                                                    value={client.id}
                                                    className="size-4"
                                                />
                                                <span>{client.name}</span>
                                            </label>
                                        ))}
                                    </div>
                                )}
                                <InputError message={errors.client_ids} />
                            </div>

                            <div className="flex items-center gap-3">
                                <Button disabled={processing}>
                                    Create project
                                </Button>
                                <Button variant="ghost" asChild>
                                    <Link href={ProjectController.index().url}>
                                        Cancel
                                    </Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

ProjectsCreate.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Projects', href: ProjectController.index() },
        { title: 'New', href: ProjectController.create() },
    ],
};
