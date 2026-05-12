import { Form, Head, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    Download,
    ExternalLink,
    FileSignature,
    FileText,
    Github,
    Pencil,
    Plus,
    Receipt,
    Share2,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import InvoiceController from '@/actions/App/Http/Controllers/InvoiceController';
import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
import { AdjustmentDialog } from '@/components/adjustment-dialog';
import { AdjustmentInvoiceDialog } from '@/components/adjustment-invoice-dialog';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { PortalActivityPanel } from '@/components/portal-activity-panel';
import { SharePortalDialog } from '@/components/share-portal-dialog';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import { dashboard } from '@/routes';
import type {
    Adjustment,
    AdjustmentStatus as AdjustmentStatusType,
    Category,
    Feature,
    FeatureStatus,
    FeatureStatusOption,
    Invoice,
    InvoiceStatus,
    PortalAccess,
    Project,
} from '@/types';

type Props = {
    project: Project & {
        categories: (Omit<Category, 'features'> & { features: Feature[] })[];
        invoices: Invoice[];
        adjustments: Adjustment[];
    };
    subtotals: Record<number, number>;
    total: number;
    feature_statuses: FeatureStatusOption[];
    portal_url: string;
    portal_accesses: PortalAccess[];
};

const invoiceStatusStyles: Record<InvoiceStatus, string> = {
    draft: 'bg-muted text-muted-foreground',
    sent: 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
    partial:
        'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
    paid: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
    void: 'bg-zinc-200 text-zinc-700 line-through dark:bg-zinc-800 dark:text-zinc-400',
};

const invoiceStatusLabels: Record<InvoiceStatus, string> = {
    draft: 'Draft',
    sent: 'Sent',
    partial: 'Partial',
    paid: 'Paid',
    void: 'Void',
};

export default function ProjectsShow({
    project,
    subtotals,
    total,
    feature_statuses,
    portal_url,
    portal_accesses,
}: Props) {
    const [categoryDialog, setCategoryDialog] = useState<
        { mode: 'create' } | { mode: 'edit'; category: Category } | null
    >(null);

    const [featureDialog, setFeatureDialog] = useState<
        | { mode: 'create'; categoryId: number }
        | { mode: 'edit'; categoryId: number; feature: Feature }
        | null
    >(null);

    const [shareOpen, setShareOpen] = useState(false);

    const [adjustmentDialog, setAdjustmentDialog] = useState<
        { mode: 'create' } | { mode: 'edit'; adjustment: Adjustment } | null
    >(null);
    const [billAdjustmentsOpen, setBillAdjustmentsOpen] = useState(false);

    const proposedAdjustments = project.adjustments.filter(
        (a) => a.status === 'proposed',
    );

    const formatMoney = (value: number) =>
        new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency: project.currency,
        }).format(value);

    return (
        <>
            <Head title={project.name} />

            <div className="px-4 py-6 space-y-6 max-w-5xl">
                <div className="flex items-start justify-between gap-4">
                    <div className="flex items-center gap-3">
                        <Button variant="ghost" size="icon" asChild>
                            <Link href={ProjectController.index().url}>
                                <ArrowLeft className="size-4" />
                            </Link>
                        </Button>
                        <Heading
                            title={project.name}
                            description={
                                project.description || 'Project workspace.'
                            }
                        />
                    </div>
                    <div className="flex gap-2">
                        <Button
                            variant="ghost"
                            onClick={() => setShareOpen(true)}
                        >
                            <Share2 className="size-4" /> Share with client
                        </Button>
                        <Button variant="ghost" asChild>
                            <a
                                href={`/projects/${project.id}/report/pdf`}
                                target="_blank"
                                rel="noreferrer"
                            >
                                <Download className="size-4" /> Scope PDF
                            </a>
                        </Button>
                        <Button variant="secondary" asChild>
                            <Link
                                href={ProjectController.edit(project.id).url}
                            >
                                <Pencil className="size-4" /> Edit project
                            </Link>
                        </Button>
                        <Button asChild>
                            <Link
                                href={`/projects/${project.id}/invoices/create`}
                            >
                                <FileText className="size-4" /> New invoice
                            </Link>
                        </Button>
                        <Button variant="secondary" asChild>
                            <Link
                                href={`/projects/${project.id}/contracts/create`}
                            >
                                <FileSignature className="size-4" /> New contract
                            </Link>
                        </Button>
                    </div>
                </div>

                <div className="border-sidebar-border/70 dark:border-sidebar-border grid gap-4 rounded-xl border p-6 md:grid-cols-3">
                    <div>
                        <p className="text-muted-foreground text-xs uppercase tracking-wide">
                            Clients
                        </p>
                        <p className="mt-1">
                            {project.clients?.length
                                ? project.clients.map((c) => c.name).join(', ')
                                : '—'}
                        </p>
                    </div>
                    <div>
                        <p className="text-muted-foreground text-xs uppercase tracking-wide">
                            Currency
                        </p>
                        <p className="mt-1">{project.currency}</p>
                    </div>
                    <div>
                        <p className="text-muted-foreground text-xs uppercase tracking-wide">
                            Repository
                        </p>
                        {project.github_url ? (
                            <a
                                href={project.github_url}
                                target="_blank"
                                rel="noreferrer"
                                className="mt-1 inline-flex items-center gap-1 underline"
                            >
                                <Github className="size-3.5" />
                                Open repo
                                <ExternalLink className="size-3" />
                            </a>
                        ) : (
                            <p className="mt-1 text-muted-foreground">—</p>
                        )}
                    </div>
                </div>

                <div className="space-y-4">
                    <div className="flex items-center justify-between">
                        <h2 className="text-lg font-semibold">Categories</h2>
                        <Button
                            onClick={() => setCategoryDialog({ mode: 'create' })}
                        >
                            <Plus className="size-4" /> Add category
                        </Button>
                    </div>

                    {project.categories.length === 0 ? (
                        <div className="border-sidebar-border/70 dark:border-sidebar-border text-muted-foreground rounded-xl border px-6 py-10 text-center">
                            No categories yet. Add one to start scoping
                            features.
                        </div>
                    ) : (
                        project.categories.map((category) => (
                            <CategoryCard
                                key={category.id}
                                project={project}
                                category={category}
                                subtotal={subtotals[category.id] ?? 0}
                                formatMoney={formatMoney}
                                onEdit={() =>
                                    setCategoryDialog({
                                        mode: 'edit',
                                        category,
                                    })
                                }
                                onAddFeature={() =>
                                    setFeatureDialog({
                                        mode: 'create',
                                        categoryId: category.id,
                                    })
                                }
                                onEditFeature={(feature) =>
                                    setFeatureDialog({
                                        mode: 'edit',
                                        categoryId: category.id,
                                        feature,
                                    })
                                }
                            />
                        ))
                    )}
                </div>

                <div className="border-sidebar-border/70 dark:border-sidebar-border flex items-center justify-between rounded-xl border bg-muted/30 px-6 py-4">
                    <span className="font-medium">Project total</span>
                    <span className="text-xl font-semibold">
                        {formatMoney(total)}
                    </span>
                </div>

                <PortalActivityPanel accesses={portal_accesses} />

                {project.invoices && project.invoices.length > 0 && (
                    <div className="space-y-2">
                        <h2 className="text-lg font-semibold">Invoices</h2>
                        <div className="border-sidebar-border/70 dark:border-sidebar-border divide-sidebar-border/40 divide-y rounded-xl border">
                            {project.invoices.map((inv) => (
                                <Link
                                    key={inv.id}
                                    href={InvoiceController.show(inv.id).url}
                                    className="flex items-center justify-between gap-4 px-4 py-3 text-sm hover:bg-muted/30"
                                >
                                    <div>
                                        <p className="font-medium">
                                            {inv.number}
                                        </p>
                                        <p className="text-muted-foreground text-xs">
                                            Issued {inv.issue_date}
                                        </p>
                                    </div>
                                    <div className="flex items-center gap-3">
                                        <span
                                            className={`rounded-full px-2 py-0.5 text-xs font-medium ${invoiceStatusStyles[inv.status]}`}
                                        >
                                            {invoiceStatusLabels[inv.status]}
                                        </span>
                                        <span className="tabular-nums">
                                            {formatMoney(parseFloat(inv.total))}
                                        </span>
                                    </div>
                                </Link>
                            ))}
                        </div>
                    </div>
                )}

                <div className="space-y-2">
                    <div className="flex items-center justify-between">
                        <h2 className="text-lg font-semibold">Adjustments</h2>
                        <div className="flex gap-2">
                            {proposedAdjustments.length > 0 && (
                                <Button
                                    variant="secondary"
                                    onClick={() => setBillAdjustmentsOpen(true)}
                                >
                                    <Receipt className="size-4" /> Bill proposed
                                    ({proposedAdjustments.length})
                                </Button>
                            )}
                            <Button
                                onClick={() =>
                                    setAdjustmentDialog({ mode: 'create' })
                                }
                            >
                                <Plus className="size-4" /> Record adjustment
                            </Button>
                        </div>
                    </div>

                    {project.adjustments.length === 0 ? (
                        <p className="text-muted-foreground border-sidebar-border/70 dark:border-sidebar-border rounded-xl border px-6 py-10 text-center text-sm">
                            No adjustments recorded yet.
                        </p>
                    ) : (
                        <div className="border-sidebar-border/70 dark:border-sidebar-border divide-sidebar-border/40 divide-y rounded-xl border">
                            {project.adjustments.map((a) => (
                                <AdjustmentRow
                                    key={a.id}
                                    project={project}
                                    adjustment={a}
                                    formatMoney={formatMoney}
                                    onEdit={() =>
                                        setAdjustmentDialog({
                                            mode: 'edit',
                                            adjustment: a,
                                        })
                                    }
                                />
                            ))}
                        </div>
                    )}
                </div>
            </div>

            <CategoryDialog
                state={categoryDialog}
                project={project}
                onClose={() => setCategoryDialog(null)}
            />

            <FeatureDialog
                state={featureDialog}
                project={project}
                statuses={feature_statuses}
                onClose={() => setFeatureDialog(null)}
            />

            <SharePortalDialog
                open={shareOpen}
                onOpenChange={setShareOpen}
                portalUrl={portal_url}
                emailAction={`/projects/${project.id}/share-link/email`}
                kind="project"
            />

            <AdjustmentDialog
                state={adjustmentDialog}
                projectId={project.id}
                categories={project.categories}
                onClose={() => setAdjustmentDialog(null)}
            />

            <AdjustmentInvoiceDialog
                open={billAdjustmentsOpen}
                onOpenChange={setBillAdjustmentsOpen}
                projectId={project.id}
                currency={project.currency}
                adjustments={proposedAdjustments}
            />
        </>
    );
}

function AdjustmentRow({
    project,
    adjustment,
    formatMoney,
    onEdit,
}: {
    project: Project;
    adjustment: Adjustment;
    formatMoney: (value: number) => string;
    onEdit: () => void;
}) {
    const status = adjustment.status as AdjustmentStatusType;
    const statusStyles: Record<AdjustmentStatusType, string> = {
        proposed: 'bg-muted text-muted-foreground',
        invoiced:
            'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
        rejected:
            'bg-zinc-200 text-zinc-700 line-through dark:bg-zinc-800 dark:text-zinc-400',
    };
    const kindStyles: Record<Adjustment['kind'], string> = {
        add: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
        modify: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
        remove: 'bg-rose-100 text-rose-800 dark:bg-rose-900/40 dark:text-rose-300',
    };
    const isProposed = status === 'proposed';

    return (
        <div className="flex items-start gap-4 px-4 py-3 text-sm">
            <div className="flex-1 min-w-0">
                <div className="flex items-center gap-2">
                    <span
                        className={`rounded-full px-1.5 py-0.5 text-[10px] font-medium uppercase tracking-wider ${kindStyles[adjustment.kind]}`}
                    >
                        {adjustment.kind}
                    </span>
                    <span className="font-medium">{adjustment.name_en}</span>
                    <span
                        className="text-muted-foreground"
                        dir="rtl"
                        lang="ar"
                    >
                        {adjustment.name_ar}
                    </span>
                </div>
                {adjustment.source_feature && (
                    <p className="text-muted-foreground text-xs">
                        References feature: {adjustment.source_feature.name_en}
                    </p>
                )}
            </div>
            <span
                className={`rounded-full px-2 py-0.5 text-xs font-medium ${statusStyles[status]}`}
            >
                {status}
            </span>
            <span className="w-24 text-right tabular-nums">
                {formatMoney(parseFloat(adjustment.price))}
            </span>
            <div className="flex gap-1">
                {isProposed && (
                    <Button variant="ghost" size="sm" onClick={onEdit}>
                        <Pencil className="size-3.5" />
                    </Button>
                )}
                {isProposed && (
                    <Form
                        action={`/projects/${project.id}/adjustments/${adjustment.id}/reject`}
                        method="post"
                        onBefore={() => confirm('Reject this adjustment?')}
                    >
                        <Button
                            type="submit"
                            variant="ghost"
                            size="sm"
                            className="text-muted-foreground"
                        >
                            Reject
                        </Button>
                    </Form>
                )}
                {isProposed && (
                    <Form
                        action={`/projects/${project.id}/adjustments/${adjustment.id}`}
                        method="delete"
                        onBefore={() => confirm('Delete this adjustment?')}
                    >
                        <Button
                            type="submit"
                            variant="ghost"
                            size="sm"
                            className="text-destructive hover:text-destructive"
                        >
                            <Trash2 className="size-3.5" />
                        </Button>
                    </Form>
                )}
                {adjustment.invoice_id && (
                    <Link
                        href={InvoiceController.show(adjustment.invoice_id).url}
                        className="text-muted-foreground hover:underline self-center text-xs"
                    >
                        on invoice →
                    </Link>
                )}
            </div>
        </div>
    );
}

type CategoryCardProps = {
    project: Project;
    category: Category;
    subtotal: number;
    formatMoney: (value: number) => string;
    onEdit: () => void;
    onAddFeature: () => void;
    onEditFeature: (feature: Feature) => void;
};

function CategoryCard({
    project,
    category,
    subtotal,
    formatMoney,
    onEdit,
    onAddFeature,
    onEditFeature,
}: CategoryCardProps) {
    const features = category.features ?? [];

    return (
        <div className="border-sidebar-border/70 dark:border-sidebar-border rounded-xl border overflow-hidden">
            <div className="bg-muted/40 flex items-center justify-between px-4 py-3">
                <div>
                    <h3 className="font-medium">{category.name}</h3>
                    {category.description && (
                        <p className="text-muted-foreground text-sm">
                            {category.description}
                        </p>
                    )}
                </div>
                <div className="flex items-center gap-2">
                    <span className="text-sm tabular-nums">
                        {formatMoney(subtotal)}
                    </span>
                    <Button variant="ghost" size="sm" onClick={onEdit}>
                        <Pencil className="size-3.5" />
                    </Button>
                    <Form
                        action={`/projects/${project.id}/categories/${category.id}`}
                        method="delete"
                        onBefore={() =>
                            confirm(
                                `Delete category "${category.name}" and all its features?`,
                            )
                        }
                    >
                        <Button
                            type="submit"
                            variant="ghost"
                            size="sm"
                            className="text-destructive hover:text-destructive"
                        >
                            <Trash2 className="size-3.5" />
                        </Button>
                    </Form>
                </div>
            </div>

            <div className="divide-sidebar-border/40 divide-y">
                {features.length === 0 ? (
                    <p className="text-muted-foreground px-4 py-6 text-center text-sm">
                        No features in this category yet.
                    </p>
                ) : (
                    features.map((feature) => (
                        <FeatureRow
                            key={feature.id}
                            project={project}
                            category={category}
                            feature={feature}
                            formatMoney={formatMoney}
                            onEdit={() => onEditFeature(feature)}
                        />
                    ))
                )}
            </div>

            <div className="border-sidebar-border/40 border-t px-4 py-2">
                <Button variant="ghost" size="sm" onClick={onAddFeature}>
                    <Plus className="size-3.5" /> Add feature
                </Button>
            </div>
        </div>
    );
}

function FeatureRow({
    project,
    category,
    feature,
    formatMoney,
    onEdit,
}: {
    project: Project;
    category: Category;
    feature: Feature;
    formatMoney: (value: number) => string;
    onEdit: () => void;
}) {
    return (
        <div className="flex items-center gap-4 px-4 py-3">
            <div className="flex-1 min-w-0">
                <div className="flex items-center gap-2">
                    <span className="font-medium">{feature.name_en}</span>
                    <span
                        className="text-muted-foreground text-sm"
                        dir="rtl"
                        lang="ar"
                    >
                        {feature.name_ar}
                    </span>
                </div>
                {feature.description_en && (
                    <p className="text-muted-foreground text-sm truncate">
                        {feature.description_en}
                    </p>
                )}
            </div>
            <StatusBadge status={feature.status} />
            {feature.hours !== null && (
                <span className="text-muted-foreground text-xs">
                    {feature.hours}h
                </span>
            )}
            <span className="text-sm tabular-nums w-24 text-right">
                {formatMoney(parseFloat(feature.price))}
            </span>
            <div className="flex gap-1">
                <Button variant="ghost" size="sm" onClick={onEdit}>
                    <Pencil className="size-3.5" />
                </Button>
                <Form
                    action={`/projects/${project.id}/categories/${category.id}/features/${feature.id}`}
                    method="delete"
                    onBefore={() =>
                        confirm(`Delete feature "${feature.name_en}"?`)
                    }
                >
                    <Button
                        type="submit"
                        variant="ghost"
                        size="sm"
                        className="text-destructive hover:text-destructive"
                    >
                        <Trash2 className="size-3.5" />
                    </Button>
                </Form>
            </div>
        </div>
    );
}

function StatusBadge({ status }: { status: FeatureStatus }) {
    const styles: Record<FeatureStatus, string> = {
        proposed: 'bg-muted text-muted-foreground',
        approved: 'bg-blue-100 text-blue-800 dark:bg-blue-900/40 dark:text-blue-300',
        in_progress: 'bg-amber-100 text-amber-800 dark:bg-amber-900/40 dark:text-amber-300',
        done: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300',
    };
    const labels: Record<FeatureStatus, string> = {
        proposed: 'Proposed',
        approved: 'Approved',
        in_progress: 'In progress',
        done: 'Done',
    };
    return (
        <span
            className={`rounded-full px-2 py-0.5 text-xs font-medium ${styles[status]}`}
        >
            {labels[status]}
        </span>
    );
}

type CategoryDialogState =
    | { mode: 'create' }
    | { mode: 'edit'; category: Category }
    | null;

function CategoryDialog({
    state,
    project,
    onClose,
}: {
    state: CategoryDialogState;
    project: Project;
    onClose: () => void;
}) {
    const isEdit = state?.mode === 'edit';
    const action = isEdit
        ? `/projects/${project.id}/categories/${state.category.id}`
        : `/projects/${project.id}/categories`;
    const method = isEdit ? 'patch' : 'post';

    return (
        <Dialog open={state !== null} onOpenChange={(open) => !open && onClose()}>
            <DialogContent>
                <DialogHeader>
                    <DialogTitle>
                        {isEdit ? 'Edit category' : 'New category'}
                    </DialogTitle>
                    <DialogDescription>
                        Categories group related features and compute their own
                        subtotal.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    key={isEdit ? state.category.id : 'create'}
                    action={action}
                    method={method}
                    onSuccess={onClose}
                    options={{ preserveScroll: true }}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="cat-name">Name</Label>
                                <Input
                                    id="cat-name"
                                    name="name"
                                    required
                                    defaultValue={
                                        isEdit ? state.category.name : ''
                                    }
                                />
                                <InputError message={errors.name} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="cat-desc">Description</Label>
                                <Textarea
                                    id="cat-desc"
                                    name="description"
                                    rows={2}
                                    defaultValue={
                                        isEdit
                                            ? state.category.description ?? ''
                                            : ''
                                    }
                                />
                                <InputError message={errors.description} />
                            </div>
                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button variant="ghost" type="button">
                                        Cancel
                                    </Button>
                                </DialogClose>
                                <Button disabled={processing}>
                                    {isEdit ? 'Save' : 'Create'}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

type FeatureDialogState =
    | { mode: 'create'; categoryId: number }
    | { mode: 'edit'; categoryId: number; feature: Feature }
    | null;

function FeatureDialog({
    state,
    project,
    statuses,
    onClose,
}: {
    state: FeatureDialogState;
    project: Project;
    statuses: FeatureStatusOption[];
    onClose: () => void;
}) {
    if (!state) {
        return (
            <Dialog open={false} onOpenChange={() => undefined}>
                <DialogContent />
            </Dialog>
        );
    }

    const isEdit = state.mode === 'edit';
    const action = isEdit
        ? `/projects/${project.id}/categories/${state.categoryId}/features/${state.feature.id}`
        : `/projects/${project.id}/categories/${state.categoryId}/features`;
    const method = isEdit ? 'patch' : 'post';
    const feature = isEdit ? state.feature : null;

    return (
        <Dialog open onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle>
                        {isEdit ? 'Edit feature' : 'New feature'}
                    </DialogTitle>
                    <DialogDescription>
                        Features carry bilingual name + description, price, and
                        status.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    key={isEdit ? state.feature.id : `create-${state.categoryId}`}
                    action={action}
                    method={method}
                    onSuccess={onClose}
                    options={{ preserveScroll: true }}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="name_en">Name (EN)</Label>
                                    <Input
                                        id="name_en"
                                        name="name_en"
                                        required
                                        defaultValue={feature?.name_en ?? ''}
                                    />
                                    <InputError message={errors.name_en} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="name_ar">Name (AR)</Label>
                                    <Input
                                        id="name_ar"
                                        name="name_ar"
                                        required
                                        dir="rtl"
                                        lang="ar"
                                        defaultValue={feature?.name_ar ?? ''}
                                    />
                                    <InputError message={errors.name_ar} />
                                </div>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="description_en">
                                        Description (EN)
                                    </Label>
                                    <Textarea
                                        id="description_en"
                                        name="description_en"
                                        rows={3}
                                        defaultValue={
                                            feature?.description_en ?? ''
                                        }
                                    />
                                    <InputError
                                        message={errors.description_en}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="description_ar">
                                        Description (AR)
                                    </Label>
                                    <Textarea
                                        id="description_ar"
                                        name="description_ar"
                                        rows={3}
                                        dir="rtl"
                                        lang="ar"
                                        defaultValue={
                                            feature?.description_ar ?? ''
                                        }
                                    />
                                    <InputError
                                        message={errors.description_ar}
                                    />
                                </div>
                            </div>

                            <div className="grid gap-4 sm:grid-cols-3">
                                <div className="grid gap-2">
                                    <Label htmlFor="price">Price</Label>
                                    <Input
                                        id="price"
                                        name="price"
                                        type="number"
                                        step="0.01"
                                        min={0}
                                        required
                                        defaultValue={feature?.price ?? '0'}
                                    />
                                    <InputError message={errors.price} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="hours">
                                        Hours (optional)
                                    </Label>
                                    <Input
                                        id="hours"
                                        name="hours"
                                        type="number"
                                        min={0}
                                        defaultValue={
                                            feature?.hours?.toString() ?? ''
                                        }
                                    />
                                    <InputError message={errors.hours} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="status">Status</Label>
                                    <StatusSelect
                                        statuses={statuses}
                                        defaultValue={
                                            feature?.status ?? 'proposed'
                                        }
                                    />
                                    <InputError message={errors.status} />
                                </div>
                            </div>

                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button variant="ghost" type="button">
                                        Cancel
                                    </Button>
                                </DialogClose>
                                <Button disabled={processing}>
                                    {isEdit ? 'Save' : 'Create'}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

function StatusSelect({
    statuses,
    defaultValue,
}: {
    statuses: FeatureStatusOption[];
    defaultValue: FeatureStatus;
}) {
    const [value, setValue] = useState<FeatureStatus>(defaultValue);
    return (
        <>
            <input type="hidden" name="status" value={value} />
            <Select
                value={value}
                onValueChange={(v) => setValue(v as FeatureStatus)}
            >
                <SelectTrigger className="w-full">
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    {statuses.map((s) => (
                        <SelectItem key={s.value} value={s.value}>
                            {s.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </>
    );
}

ProjectsShow.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Projects', href: ProjectController.index() },
    ],
};
