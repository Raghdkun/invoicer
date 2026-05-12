import { Form, router } from '@inertiajs/react';
import { Check, Copy, Mail } from 'lucide-react';
import { useState } from 'react';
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

type Props = {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    portalUrl: string;
    /** POST endpoint that emails the link to the project's clients. */
    emailAction: string;
    /** Friendly label for what's being shared, e.g. "project" or "contract". */
    kind: string;
};

export function SharePortalDialog({
    open,
    onOpenChange,
    portalUrl,
    emailAction,
    kind,
}: Props) {
    const [copied, setCopied] = useState(false);

    const copy = async () => {
        try {
            await navigator.clipboard.writeText(portalUrl);
            setCopied(true);
            window.setTimeout(() => setCopied(false), 1500);
        } catch {
            window.prompt('Copy the link below', portalUrl);
        }
    };

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle>Share {kind} with client</DialogTitle>
                    <DialogDescription>
                        Anyone with this link can view the {kind} read-only.
                        Valid for 30 days, no password required.
                    </DialogDescription>
                </DialogHeader>

                <div className="space-y-3">
                    <div className="flex gap-2">
                        <Input
                            readOnly
                            value={portalUrl}
                            onFocus={(e) => e.target.select()}
                            className="font-mono text-xs"
                        />
                        <Button
                            type="button"
                            variant="secondary"
                            onClick={copy}
                        >
                            {copied ? (
                                <Check className="size-4" />
                            ) : (
                                <Copy className="size-4" />
                            )}
                            {copied ? 'Copied' : 'Copy'}
                        </Button>
                    </div>

                    <Form
                        action={emailAction}
                        method="post"
                        onSuccess={() => {
                            onOpenChange(false);
                            router.reload({ only: ['flash'] });
                        }}
                        options={{ preserveScroll: true }}
                    >
                        {({ processing, errors }) => (
                            <div className="space-y-2">
                                <Button
                                    type="submit"
                                    disabled={processing}
                                    className="w-full"
                                >
                                    <Mail className="size-4" /> Email this link
                                    to the project's client(s)
                                </Button>
                                {typeof errors.email === 'string' && (
                                    <p className="text-destructive text-sm">
                                        {errors.email}
                                    </p>
                                )}
                            </div>
                        )}
                    </Form>
                </div>

                <DialogFooter>
                    <DialogClose asChild>
                        <Button variant="ghost" type="button">
                            Close
                        </Button>
                    </DialogClose>
                </DialogFooter>
            </DialogContent>
        </Dialog>
    );
}
