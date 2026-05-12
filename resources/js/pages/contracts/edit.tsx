import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useState } from 'react';
import ContractController from '@/actions/App/Http/Controllers/ContractController';
import Heading from '@/components/heading';
import { HtmlEditorField } from '@/components/html-editor-field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { dashboard } from '@/routes';
import type { Contract } from '@/types';

type Props = {
    contract: Contract & { project: NonNullable<Contract['project']> };
};

export default function ContractEdit({ contract }: Props) {
    const [body, setBody] = useState(contract.body);

    return (
        <>
            <Head title={`Edit ${contract.title}`} />

            <div className="px-4 py-6 space-y-6 max-w-5xl">
                <div className="flex items-center gap-3">
                    <Button variant="ghost" size="icon" asChild>
                        <Link href={ContractController.show(contract.id).url}>
                            <ArrowLeft className="size-4" />
                        </Link>
                    </Button>
                    <Heading
                        title={`Edit ${contract.title} (v${contract.version})`}
                        description="Draft contracts only. Once sent or signed, edits are locked."
                    />
                </div>

                <Form
                    {...ContractController.update.form(contract.id)}
                    options={{ preserveScroll: true }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="title">Title</Label>
                                <Input
                                    id="title"
                                    name="title"
                                    required
                                    defaultValue={contract.title}
                                />
                                <InputError message={errors.title} />
                            </div>

                            <section className="space-y-4">
                                <h3 className="font-medium">Service provider</h3>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <Field
                                        name="dev_team_name"
                                        label="Legal name"
                                        defaultValue={contract.dev_team_name}
                                        required
                                        error={errors.dev_team_name}
                                    />
                                    <Field
                                        name="dev_team_email"
                                        label="Email"
                                        type="email"
                                        defaultValue={
                                            contract.dev_team_email ?? ''
                                        }
                                        error={errors.dev_team_email}
                                    />
                                    <Field
                                        name="dev_team_phone"
                                        label="Phone"
                                        defaultValue={
                                            contract.dev_team_phone ?? ''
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
                                                contract.dev_team_address ?? ''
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
                                        defaultValue={contract.client_name}
                                        required
                                        error={errors.client_name}
                                    />
                                    <Field
                                        name="client_phone"
                                        label="Phone"
                                        defaultValue={
                                            contract.client_phone ?? ''
                                        }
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
                                                contract.client_address ?? ''
                                            }
                                        />
                                        <InputError
                                            message={errors.client_address}
                                        />
                                    </div>
                                </div>
                            </section>

                            <section className="grid gap-2">
                                <Label>Body</Label>
                                <HtmlEditorField
                                    name="body"
                                    value={body}
                                    onChange={setBody}
                                />
                                <InputError message={errors.body} />
                            </section>

                            <div className="flex items-center gap-3">
                                <Button disabled={processing}>
                                    Save changes
                                </Button>
                                <Button variant="ghost" asChild>
                                    <Link
                                        href={
                                            ContractController.show(contract.id)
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

ContractEdit.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Contracts', href: ContractController.index() },
    ],
};
