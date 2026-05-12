import { Form, Head } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { SignatureCanvas } from '@/components/signature-canvas';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { PortalLayout } from '@/layouts/portal-layout';
import type {
    Contract,
    ContractSignature,
    ContractStatus,
    Team,
} from '@/types';

type Props = {
    contract: Contract & {
        project: NonNullable<Contract['project']>;
        team: Pick<Team, 'id' | 'name' | 'profile_legal_name'>;
    };
    admin_signature: ContractSignature | null;
    client_signature: ContractSignature | null;
    can_sign: boolean;
    pdf_url: string;
    sign_url: string;
};

const statusStyles: Record<ContractStatus, string> = {
    draft: 'bg-muted text-muted-foreground',
    sent: 'bg-blue-100 text-blue-800',
    partially_signed: 'bg-amber-100 text-amber-800',
    fully_signed: 'bg-emerald-100 text-emerald-800',
    void: 'bg-zinc-200 text-zinc-700 line-through',
};

const statusLabels: Record<ContractStatus, string> = {
    draft: 'Draft',
    sent: 'Awaiting your signature',
    partially_signed: 'Awaiting one signature',
    fully_signed: 'Fully signed',
    void: 'Void',
};

export default function PortalContract({
    contract,
    admin_signature,
    client_signature,
    can_sign,
    pdf_url,
    sign_url,
}: Props) {
    const [signatureData, setSignatureData] = useState<string | null>(null);

    const providerName =
        contract.team.profile_legal_name ?? contract.team.name;

    return (
        <PortalLayout
            title={contract.title}
            subtitle={`${contract.project.name} · Version ${contract.version}`}
            providerName={providerName}
        >
            <Head title={`${contract.title} — Sign`} />

            <div className="flex items-start justify-between gap-4">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {contract.title}
                    </h1>
                    <p className="text-muted-foreground mt-1 text-sm">
                        {contract.project.name} · Version {contract.version}
                    </p>
                </div>
                <div className="flex items-center gap-3">
                    <span
                        className={`rounded-full px-2 py-0.5 text-xs font-medium ${statusStyles[contract.status]}`}
                    >
                        {statusLabels[contract.status]}
                    </span>
                    <a
                        href={pdf_url}
                        target="_blank"
                        rel="noreferrer"
                        className="border-sidebar-border/70 hover:bg-muted/50 inline-flex h-9 items-center gap-2 rounded-md border bg-background px-3 text-sm font-medium"
                    >
                        <Download className="size-4" /> PDF
                    </a>
                </div>
            </div>

            <article
                className="border-sidebar-border/70 dark:border-sidebar-border prose prose-sm dark:prose-invert mt-6 max-w-none rounded-xl border bg-background p-8"
                dangerouslySetInnerHTML={{ __html: contract.body }}
            />

            <div className="mt-6 grid gap-4 md:grid-cols-2">
                <SignatureCard
                    title="Service provider"
                    partyName={contract.dev_team_name}
                    signature={admin_signature}
                />
                <SignatureCard
                    title="Client"
                    partyName={contract.client_name}
                    signature={client_signature}
                />
            </div>

            {can_sign && (
                <section className="border-sidebar-border/70 dark:border-sidebar-border mt-8 rounded-xl border bg-background p-6">
                    <h2 className="text-base font-semibold">
                        Sign as the client
                    </h2>
                    <p className="text-muted-foreground mt-1 text-sm">
                        By signing below you confirm you've read the contract
                        and accept its terms. We'll record your IP and the
                        timestamp.
                    </p>

                    <Form
                        action={sign_url}
                        method="post"
                        options={{ preserveScroll: true }}
                        className="mt-4 space-y-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2 max-w-md">
                                    <Label htmlFor="signer_name">
                                        Your full legal name
                                    </Label>
                                    <Input
                                        id="signer_name"
                                        name="signer_name"
                                        required
                                    />
                                    <InputError message={errors.signer_name} />
                                </div>

                                <div className="grid gap-2">
                                    <Label>Signature</Label>
                                    <input
                                        type="hidden"
                                        name="signature_image"
                                        value={signatureData ?? ''}
                                    />
                                    <SignatureCanvas
                                        onChange={setSignatureData}
                                    />
                                    <InputError
                                        message={errors.signature_image}
                                    />
                                </div>

                                <Button
                                    disabled={processing || !signatureData}
                                >
                                    Sign contract
                                </Button>
                            </>
                        )}
                    </Form>
                </section>
            )}

            {!can_sign && contract.status === 'fully_signed' && (
                <p className="text-muted-foreground mt-8 text-center text-sm">
                    Thank you — this contract is fully signed. Download a copy
                    using the PDF button above.
                </p>
            )}
        </PortalLayout>
    );
}

function SignatureCard({
    title,
    partyName,
    signature,
}: {
    title: string;
    partyName: string;
    signature: ContractSignature | null;
}) {
    return (
        <div className="border-sidebar-border/70 dark:border-sidebar-border bg-background rounded-xl border p-4">
            <p className="text-muted-foreground text-xs uppercase tracking-wide">
                {title}
            </p>
            <p className="mt-1 font-medium">{partyName}</p>
            {signature ? (
                <div className="mt-3 space-y-2">
                    <img
                        src={signature.signature_image}
                        alt="Signature"
                        className="border-sidebar-border/40 max-h-24 rounded border bg-background p-1"
                    />
                    <p className="text-muted-foreground text-xs">
                        Signed by <strong>{signature.signer_name}</strong> on{' '}
                        {new Date(signature.signed_at).toLocaleString()}
                    </p>
                </div>
            ) : (
                <p className="text-muted-foreground mt-3 italic text-sm">
                    Awaiting signature
                </p>
            )}
        </div>
    );
}
