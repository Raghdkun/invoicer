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
import type { ClientSummary, Project } from '@/types';

type Props = {
    project: Project;
    clients: ClientSummary[];
    selected_client_ids: number[];
};

export default function ProjectsEdit({
    project,
    clients,
    selected_client_ids,
}: Props) {
    return (
        <>
            <Head title={`Edit ${project.name}`} />

            <div className="px-4 py-6 space-y-6 max-w-2xl">
                <div className="flex items-center gap-3">
                    <Button variant="ghost" size="icon" asChild>
                        <Link href={ProjectController.show(project.id).url}>
                            <ArrowLeft className="size-4" />
                        </Link>
                    </Button>
                    <Heading
                        title={`Edit ${project.name}`}
                        description="Update project meta and assigned clients."
                    />
                </div>

                <Form
                    {...ProjectController.update.form(project.id)}
                    options={{ preserveScroll: true }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Project name</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    required
                                    defaultValue={project.name}
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="description">Description</Label>
                                <Textarea
                                    id="description"
                                    name="description"
                                    rows={3}
                                    defaultValue={project.description ?? ''}
                                />
                                <InputError message={errors.description} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="github_url">GitHub repo</Label>
                                <Input
                                    id="github_url"
                                    name="github_url"
                                    type="url"
                                    defaultValue={project.github_url ?? ''}
                                />
                                <InputError message={errors.github_url} />
                            </div>

                            <div className="grid gap-2 max-w-xs">
                                <Label htmlFor="currency">Currency</Label>
                                <CurrencySelect
                                    defaultValue={project.currency}
                                />
                                <InputError message={errors.currency} />
                            </div>

                            <div className="grid gap-2">
                                <Label>Clients</Label>
                                {clients.length === 0 ? (
                                    <p className="text-muted-foreground text-sm">
                                        No clients available.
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
                                                    defaultChecked={selected_client_ids.includes(
                                                        client.id,
                                                    )}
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
                                    Save changes
                                </Button>
                                <Button variant="ghost" asChild>
                                    <Link
                                        href={
                                            ProjectController.show(project.id)
                                                .url
                                        }
                                    >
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

ProjectsEdit.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Projects', href: ProjectController.index() },
    ],
};
