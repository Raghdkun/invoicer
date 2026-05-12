import { Form, Head, Link, router } from '@inertiajs/react';
import { ArrowLeft, Download, Pencil, Send, Share2 } from 'lucide-react';
import { useState } from 'react';
import ContractController from '@/actions/App/Http/Controllers/ContractController';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { PortalActivityPanel } from '@/components/portal-activity-panel';
import { SharePortalDialog } from '@/components/share-portal-dialog';
import { SignatureCanvas } from '@/components/signature-canvas';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { dashboard } from '@/routes';
import type {
    Contract,
    ContractSignature,
    ContractStatus,
    PortalAccess,
} from '@/types';

type Props = {
    contract: Contract & { project: NonNullable<Contract['project']> };
    admin_signature: ContractSignature | null;
    client_signature: ContractSignature | null;
    portal_url: string;
    portal_accesses: PortalAccess[];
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

export default function ContractShow({
    contract,
    admin_signature,
    client_signature,
    portal_url,
    portal_accesses,
}: Props) {
    const [signOpen, setSignOpen] = useState(false);
    const [shareOpen, setShareOpen] = useState(false);
    const [signatureData, setSignatureData] = useState<string | null>(null);

    const canEdit = contract.status === 'draft';
    const canSend = contract.status === 'draft';
    const canSignAdmin =
        contract.status !== 'draft' &&
        contract.status !== 'void' &&
        !admin_signature;
    const canVoid = contract.status !== 'void';

    return (
        <>
            <Head title={contract.title} />

            <div className="px-4 py-6 space-y-6 max-w-5xl">
                <div className="flex items-start justify-between gap-4">
                    <div className="flex items-center gap-3">
                        <Button variant="ghost" size="icon" asChild>
                            <Link href={ContractController.index().url}>
                                <ArrowLeft className="size-4" />
                            </Link>
                        </Button>
                        <div>
                            <Heading
                                title={`${contract.title} — v${contract.version}`}
                                variant="small"
                            />
                            <div className="text-muted-foreground text-sm">
                                {contract.project.name}
                            </div>
                        </div>
                    </div>
                    <div className="flex items-center gap-2">
                        <span
                            className={`rounded-full px-2 py-0.5 text-xs font-medium ${statusStyles[contract.status]}`}
                        >
                            {statusLabels[contract.status]}
                        </span>
                        <Button variant="ghost" size="sm" asChild>
                            <a
                                href={`/contracts/${contract.id}/pdf`}
                                target="_blank"
                                rel="noreferrer"
                            >
                                <Download className="size-3.5" /> PDF
                            </a>
                        </Button>
                        <Button
                            variant="ghost"
                            size="sm"
                            onClick={() => setShareOpen(true)}
                        >
                            <Share2 className="size-3.5" /> Share
                        </Button>
                        {canEdit && (
                            <Button variant="ghost" size="sm" asChild>
                                <Link
                                    href={
                                        ContractController.edit(contract.id).url
                                    }
                                >
                                    <Pencil className="size-3.5" /> Edit
                                </Link>
                            </Button>
                        )}
                        {canSend && (
                            <Form
                                action={`/contracts/${contract.id}/send`}
                                method="post"
                            >
                                <Button type="submit" size="sm">
                                    <Send className="size-3.5" /> Mark sent
                                </Button>
                            </Form>
                        )}
                        {canSignAdmin && (
                            <Button
                                size="sm"
                                onClick={() => setSignOpen(true)}
                            >
                                Sign as provider
                            </Button>
                        )}
                        {canVoid && (
                            <Form
                                action={`/contracts/${contract.id}/void`}
                                method="post"
                                onBefore={() =>
                                    confirm('Void this contract?')
                                }
                            >
                                <Button
                                    type="submit"
                                    variant="ghost"
                                    size="sm"
                                    className="text-destructive"
                                >
                                    Void
                                </Button>
                            </Form>
                        )}
                    </div>
                </div>

                <article
                    className="border-sidebar-border/70 dark:border-sidebar-border prose prose-sm dark:prose-invert max-w-none rounded-xl border bg-background p-8"
                    dangerouslySetInnerHTML={{ __html: contract.body }}
                />

                <div className="grid gap-4 md:grid-cols-2">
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

                <PortalActivityPanel accesses={portal_accesses} />
            </div>

            <Dialog open={signOpen} onOpenChange={setSignOpen}>
                <DialogContent className="sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>Sign as service provider</DialogTitle>
                        <DialogDescription>
                            Draw your signature below and type your full legal
                            name. We'll record your IP and the timestamp.
                        </DialogDescription>
                    </DialogHeader>
                    <Form
                        action={`/contracts/${contract.id}/signatures`}
                        method="post"
                        onSuccess={() => {
                            setSignOpen(false);
                            setSignatureData(null);
                            router.reload({
                                only: [
                                    'contract',
                                    'admin_signature',
                                    'client_signature',
                                ],
                            });
                        }}
                        options={{ preserveScroll: true }}
                        className="space-y-4"
                    >
                        {({ processing, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="signer_name">
                                        Full legal name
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

                                <DialogFooter>
                                    <DialogClose asChild>
                                        <Button variant="ghost" type="button">
                                            Cancel
                                        </Button>
                                    </DialogClose>
                                    <Button
                                        disabled={
                                            processing || !signatureData
                                        }
                                    >
                                        Sign
                                    </Button>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>

            <SharePortalDialog
                open={shareOpen}
                onOpenChange={setShareOpen}
                portalUrl={portal_url}
                emailAction={`/contracts/${contract.id}/share-link/email`}
                kind="contract"
            />
        </>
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
        <div className="border-sidebar-border/70 dark:border-sidebar-border rounded-xl border p-4">
            <p className="text-muted-foreground text-xs uppercase tracking-wide">
                {title}
            </p>
            <p className="mt-1 font-medium">{partyName}</p>
            {signature ? (
                <div className="mt-3 space-y-2">
                    <img
                        src={signature.signature_image}
                        alt="Signature"
                        className="max-h-24 rounded border border-sidebar-border/40 bg-background p-1"
                    />
                    <p className="text-muted-foreground text-xs">
                        Signed by <strong>{signature.signer_name}</strong> on{' '}
                        {new Date(signature.signed_at).toLocaleString()}
                        {signature.ip_address
                            ? ` · IP ${signature.ip_address}`
                            : ''}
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

ContractShow.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Contracts', href: ContractController.index() },
    ],
};
