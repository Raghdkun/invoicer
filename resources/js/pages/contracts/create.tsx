import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useState } from 'react';
import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
import Heading from '@/components/heading';
import { HtmlEditorField } from '@/components/html-editor-field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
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
import type { Project } from '@/types';

type TemplateOption = {
    id: number;
    name: string;
    body: string;
    is_default: boolean;
};

type Defaults = {
    name: string;
    email: string | null;
    phone: string | null;
    address: string | null;
};

type Props = {
    project: Project;
    templates: TemplateOption[];
    default_body: string;
    selected_body: string | null;
    next_version: number;
    dev_team_defaults: Defaults;
    client_defaults: { name: string; phone: string; address: string };
};

const BUILTIN = 'builtin' as const;

export default function ContractCreate({
    project,
    templates,
    default_body,
    selected_body,
    next_version,
    dev_team_defaults,
    client_defaults,
}: Props) {
    const [templateChoice, setTemplateChoice] = useState<string>(BUILTIN);
    const [body, setBody] = useState(selected_body ?? default_body);

    const onTemplateChange = (value: string) => {
        setTemplateChoice(value);
        if (value === BUILTIN) {
            setBody(default_body);
            return;
        }
        const t = templates.find((x) => String(x.id) === value);
        if (t) {
            setBody(t.body);
        }
    };

    return (
        <>
            <Head title={`New contract — ${project.name}`} />

            <div className="px-4 py-6 space-y-6 max-w-5xl">
                <div className="flex items-center gap-3">
                    <Button variant="ghost" size="icon" asChild>
                        <Link
                            href={ProjectController.show(project.id).url}
                        >
                            <ArrowLeft className="size-4" />
                        </Link>
                    </Button>
                    <Heading
                        title={`New contract — v${next_version}`}
                        description={`For project: ${project.name}`}
                    />
                </div>

                <Form
                    action={`/projects/${project.id}/contracts`}
                    method="post"
                    options={{ preserveScroll: true }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="title">Title</Label>
                                    <Input
                                        id="title"
                                        name="title"
                                        required
                                        defaultValue="Software Development Agreement"
                                    />
                                    <InputError message={errors.title} />
                                </div>
                                <div className="grid gap-2">
                                    <Label>Template</Label>
                                    <input
                                        type="hidden"
                                        name="contract_template_id"
                                        value={
                                            templateChoice === BUILTIN
                                                ? ''
                                                : templateChoice
                                        }
                                    />
                                    <Select
                                        value={templateChoice}
                                        onValueChange={onTemplateChange}
                                    >
                                        <SelectTrigger className="w-full">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value={BUILTIN}>
                                                Syria — built-in
                                            </SelectItem>
                                            {templates.map((t) => (
                                                <SelectItem
                                                    key={t.id}
                                                    value={String(t.id)}
                                                >
                                                    {t.name}
                                                    {t.is_default
                                                        ? ' (default)'
                                                        : ''}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                            </div>

                            <section className="space-y-4">
                                <h3 className="font-medium">Service provider</h3>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field
                                        name="dev_team_name"
                                        label="Legal name"
                                        defaultValue={dev_team_defaults.name}
                                        required
                                        error={errors.dev_team_name}
                                    />
                                    <Field
                                        name="dev_team_email"
                                        label="Email"
                                        type="email"
                                        defaultValue={
                                            dev_team_defaults.email ?? ''
                                        }
                                        error={errors.dev_team_email}
                                    />
                                    <Field
                                        name="dev_team_phone"
                                        label="Phone"
                                        defaultValue={
                                            dev_team_defaults.phone ?? ''
                                        }
                                        error={errors.dev_team_phone}
                                    />
                                    <div className="grid gap-2">
                                        <Label htmlFor="dev_team_address">
                                            Address
                                        </Label>
                                        <Textarea
                                            id="dev_team_address"
                                            name="dev_team_address"
                                            rows={2}
                                            defaultValue={
                                                dev_team_defaults.address ?? ''
                                            }
                                        />
                                        <InputError
                                            message={errors.dev_team_address}
                                        />
                                    </div>
                                </div>
                            </section>

                            <section className="space-y-4">
                                <h3 className="font-medium">Client</h3>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field
                                        name="client_name"
                                        label="Legal name"
                                        defaultValue={client_defaults.name}
                                        required
                                        error={errors.client_name}
                                    />
                                    <Field
                                        name="client_phone"
                                        label="Phone"
                                        defaultValue={client_defaults.phone}
                                        error={errors.client_phone}
                                    />
                                    <div className="grid gap-2 sm:col-span-2">
                                        <Label htmlFor="client_address">
                                            Address
                                        </Label>
                                        <Textarea
                                            id="client_address"
                                            name="client_address"
                                            rows={2}
                                            defaultValue={
                                                client_defaults.address
                                            }
                                        />
                                        <InputError
                                            message={errors.client_address}
                                        />
                                    </div>
                                </div>
                            </section>

                            <section className="grid gap-2">
                                <div className="flex items-center justify-between">
                                    <Label>Body</Label>
                                    <span className="text-muted-foreground text-xs">
                                        Placeholders resolved on save. Switch to
                                        Preview to verify layout.
                                    </span>
                                </div>
                                <HtmlEditorField
                                    name="body"
                                    value={body}
                                    onChange={setBody}
                                    highlightPlaceholders
                                />
                                <InputError message={errors.body} />
                            </section>

                            <div className="flex items-center gap-3">
                                <Button disabled={processing}>
                                    Create draft contract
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

function Field({
    name,
    label,
    type = 'text',
    required,
    defaultValue,
    error,
}: {
    name: string;
    label: string;
    type?: string;
    required?: boolean;
    defaultValue?: string;
    error?: string;
}) {
    return (
        <div className="grid gap-2">
            <Label htmlFor={name}>{label}</Label>
            <Input
                id={name}
                name={name}
                type={type}
                required={required}
                defaultValue={defaultValue}
            />
            <InputError message={error} />
        </div>
    );
}

ContractCreate.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Projects', href: ProjectController.index() },
    ],
};
