import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import ClientController from '@/actions/App/Http/Controllers/ClientController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import { dashboard } from '@/routes';
import type { Client } from '@/types';

type Props = { client: Client };

export default function ClientsEdit({ client }: Props) {
    return (
        <>
            <Head title={`Edit ${client.name}`} />

            <div className="px-4 py-6 space-y-6 max-w-2xl">
                <div className="flex items-center gap-3">
                    <Button variant="ghost" size="icon" asChild>
                        <Link href={ClientController.show(client.id).url}>
                            <ArrowLeft className="size-4" />
                        </Link>
                    </Button>
                    <Heading
                        title={`Edit ${client.name}`}
                        description="Update contact details and notes."
                    />
                </div>

                <Form
                    {...ClientController.update.form(client.id)}
                    options={{ preserveScroll: true }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <Field
                                name="name"
                                label="Name"
                                required
                                defaultValue={client.name}
                                error={errors.name}
                            />
                            <Field
                                name="email"
                                label="Email"
                                type="email"
                                defaultValue={client.email ?? ''}
                                error={errors.email}
                            />
                            <Field
                                name="phone"
                                label="Phone"
                                required
                                defaultValue={client.phone}
                                error={errors.phone}
                            />

                            <div className="grid gap-2">
                                <Label htmlFor="address">Address</Label>
                                <Textarea
                                    id="address"
                                    name="address"
                                    placeholder="Optional"
                                    defaultValue={client.address ?? ''}
                                    rows={2}
                                />
                                <InputError message={errors.address} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="notes">Internal notes</Label>
                                <Textarea
                                    id="notes"
                                    name="notes"
                                    defaultValue={client.notes ?? ''}
                                    rows={3}
                                />
                                <InputError message={errors.notes} />
                            </div>

                            <div className="flex items-center gap-3">
                                <Button disabled={processing}>
                                    Save changes
                                </Button>
                                <Button variant="ghost" asChild>
                                    <Link
                                        href={
                                            ClientController.show(client.id)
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

type FieldProps = {
    name: string;
    label: string;
    type?: string;
    required?: boolean;
    defaultValue?: string;
    error?: string;
};

function Field({
    name,
    label,
    type = 'text',
    required,
    defaultValue,
    error,
}: FieldProps) {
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

ClientsEdit.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Clients', href: ClientController.index() },
    ],
};
