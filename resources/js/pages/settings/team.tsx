import { Form, Head } from '@inertiajs/react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Textarea } from '@/components/ui/textarea';
import type { Team } from '@/types';

type Props = { team: Team };

export default function TeamSettings({ team }: Props) {
    return (
        <>
            <Head title="Team profile" />

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Team profile"
                    description="This information pre-fills the service-provider side of contracts and PDFs."
                />

                <Form
                    action="/settings/team"
                    method="patch"
                    options={{ preserveScroll: true }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="name">Team name</Label>
                                <Input
                                    id="name"
                                    name="name"
                                    required
                                    defaultValue={team.name}
                                />
                                <InputError message={errors.name} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="profile_legal_name">
                                    Legal name
                                </Label>
                                <Input
                                    id="profile_legal_name"
                                    name="profile_legal_name"
                                    placeholder="e.g. PNE United LLC"
                                    defaultValue={
                                        team.profile_legal_name ?? ''
                                    }
                                />
                                <InputError
                                    message={errors.profile_legal_name}
                                />
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="profile_email">
                                        Contact email
                                    </Label>
                                    <Input
                                        id="profile_email"
                                        type="email"
                                        name="profile_email"
                                        defaultValue={
                                            team.profile_email ?? ''
                                        }
                                    />
                                    <InputError
                                        message={errors.profile_email}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="profile_phone">
                                        Phone
                                    </Label>
                                    <Input
                                        id="profile_phone"
                                        name="profile_phone"
                                        defaultValue={
                                            team.profile_phone ?? ''
                                        }
                                    />
                                    <InputError
                                        message={errors.profile_phone}
                                    />
                                </div>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="profile_address">Address</Label>
                                <Textarea
                                    id="profile_address"
                                    name="profile_address"
                                    rows={3}
                                    defaultValue={team.profile_address ?? ''}
                                />
                                <InputError message={errors.profile_address} />
                            </div>

                            <Button disabled={processing}>
                                Save profile
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}
