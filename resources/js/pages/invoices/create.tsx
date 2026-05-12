import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft, Plus, Trash2 } from 'lucide-react';
import { useMemo, useState } from 'react';
import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
import Heading from '@/components/heading';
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
import type { Category, DiscountType, Feature, Project } from '@/types';

type CategoryWithFeatures = Omit<Category, 'features'> & {
    features: Feature[];
};

type Props = {
    project: Omit<Project, 'categories'> & {
        categories: CategoryWithFeatures[];
    };
};

type MilestoneInput = {
    name: string;
    amount: string;
    due_date: string;
};

export default function InvoicesCreate({ project }: Props) {
    const allFeatureIds = useMemo(
        () =>
            project.categories.flatMap((c) =>
                c.features.map((f) => f.id),
            ),
        [project],
    );

    const [selectedIds, setSelectedIds] = useState<Set<number>>(
        new Set(allFeatureIds),
    );
    const [discountType, setDiscountType] = useState<DiscountType | ''>('');
    const [discountValue, setDiscountValue] = useState('');
    const [milestones, setMilestones] = useState<MilestoneInput[]>([]);

    const toggle = (id: number) => {
        setSelectedIds((s) => {
            const next = new Set(s);
            if (next.has(id)) {
                next.delete(id);
            } else {
                next.add(id);
            }
            return next;
        });
    };

    const subtotal = useMemo(() => {
        return project.categories
            .flatMap((c) => c.features)
            .filter((f) => selectedIds.has(f.id))
            .reduce((sum, f) => sum + parseFloat(f.price), 0);
    }, [project, selectedIds]);

    const discountAmount = useMemo(() => {
        const v = parseFloat(discountValue || '0');
        if (!discountType || isNaN(v)) {
            return 0;
        }
        return discountType === 'percent' ? (subtotal * v) / 100 : v;
    }, [discountType, discountValue, subtotal]);

    const total = Math.max(0, subtotal - discountAmount);

    const fmt = (n: number) =>
        new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency: project.currency,
        }).format(n);

    const addMilestone = () =>
        setMilestones((m) => [
            ...m,
            { name: '', amount: '', due_date: '' },
        ]);

    const removeMilestone = (index: number) =>
        setMilestones((m) => m.filter((_, i) => i !== index));

    const updateMilestone = (
        index: number,
        field: keyof MilestoneInput,
        value: string,
    ) => {
        setMilestones((m) =>
            m.map((entry, i) =>
                i === index ? { ...entry, [field]: value } : entry,
            ),
        );
    };

    return (
        <>
            <Head title={`New invoice — ${project.name}`} />

            <div className="px-4 py-6 space-y-6 max-w-4xl">
                <div className="flex items-center gap-3">
                    <Button variant="ghost" size="icon" asChild>
                        <Link href={ProjectController.show(project.id).url}>
                            <ArrowLeft className="size-4" />
                        </Link>
                    </Button>
                    <Heading
                        title={`New invoice for ${project.name}`}
                        description="Pick which features to bill, set milestones and discount."
                    />
                </div>

                <Form
                    action={`/projects/${project.id}/invoices`}
                    method="post"
                    options={{ preserveScroll: true }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="issue_date">
                                        Issue date
                                    </Label>
                                    <Input
                                        id="issue_date"
                                        name="issue_date"
                                        type="date"
                                        required
                                        defaultValue={
                                            new Date()
                                                .toISOString()
                                                .slice(0, 10)
                                        }
                                    />
                                    <InputError message={errors.issue_date} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="due_date">
                                        Due date (optional)
                                    </Label>
                                    <Input
                                        id="due_date"
                                        name="due_date"
                                        type="date"
                                    />
                                    <InputError message={errors.due_date} />
                                </div>
                            </div>

                            <section className="space-y-4">
                                <h3 className="font-medium">Features to bill</h3>
                                {project.categories.length === 0 ? (
                                    <p className="text-muted-foreground text-sm">
                                        This project has no categories or
                                        features yet.
                                    </p>
                                ) : (
                                    project.categories.map((cat) => (
                                        <div
                                            key={cat.id}
                                            className="border-sidebar-border/70 dark:border-sidebar-border rounded-md border"
                                        >
                                            <div className="bg-muted/40 px-3 py-2 font-medium text-sm">
                                                {cat.name}
                                            </div>
                                            {cat.features.length === 0 ? (
                                                <p className="text-muted-foreground px-3 py-3 text-sm">
                                                    No features.
                                                </p>
                                            ) : (
                                                cat.features.map((f) => (
                                                    <label
                                                        key={f.id}
                                                        className="border-sidebar-border/40 flex cursor-pointer items-center justify-between gap-3 border-t px-3 py-2 text-sm hover:bg-muted/20"
                                                    >
                                                        <div className="flex items-center gap-2">
                                                            <input
                                                                type="checkbox"
                                                                name="feature_ids[]"
                                                                value={f.id}
                                                                checked={selectedIds.has(
                                                                    f.id,
                                                                )}
                                                                onChange={() =>
                                                                    toggle(f.id)
                                                                }
                                                                className="size-4"
                                                            />
                                                            <span>
                                                                {f.name_en}
                                                            </span>
                                                            <span
                                                                className="text-muted-foreground"
                                                                dir="rtl"
                                                                lang="ar"
                                                            >
                                                                {f.name_ar}
                                                            </span>
                                                        </div>
                                                        <span className="tabular-nums">
                                                            {fmt(
                                                                parseFloat(
                                                                    f.price,
                                                                ),
                                                            )}
                                                        </span>
                                                    </label>
                                                ))
                                            )}
                                        </div>
                                    ))
                                )}
                                <InputError message={errors.feature_ids} />
                            </section>

                            <section className="space-y-4">
                                <h3 className="font-medium">Discount (optional)</h3>
                                <div className="grid gap-4 sm:grid-cols-3">
                                    <div className="grid gap-2">
                                        <Label htmlFor="discount_type">
                                            Type
                                        </Label>
                                        <input
                                            type="hidden"
                                            name="discount_type"
                                            value={discountType}
                                        />
                                        <Select
                                            value={discountType || 'none'}
                                            onValueChange={(v) =>
                                                setDiscountType(
                                                    v === 'none'
                                                        ? ''
                                                        : (v as DiscountType),
                                                )
                                            }
                                        >
                                            <SelectTrigger className="w-full">
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="none">
                                                    None
                                                </SelectItem>
                                                <SelectItem value="amount">
                                                    Fixed amount
                                                </SelectItem>
                                                <SelectItem value="percent">
                                                    Percent
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="discount_value">
                                            Value
                                        </Label>
                                        <Input
                                            id="discount_value"
                                            name="discount_value"
                                            type="number"
                                            step="0.01"
                                            min={0}
                                            value={discountValue}
                                            onChange={(e) =>
                                                setDiscountValue(e.target.value)
                                            }
                                            disabled={!discountType}
                                        />
                                        <InputError
                                            message={errors.discount_value}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="discount_label">
                                            Label
                                        </Label>
                                        <Input
                                            id="discount_label"
                                            name="discount_label"
                                            placeholder="e.g. Loyalty discount"
                                            disabled={!discountType}
                                        />
                                        <InputError
                                            message={errors.discount_label}
                                        />
                                    </div>
                                </div>
                            </section>

                            <section className="space-y-4">
                                <div className="flex items-center justify-between">
                                    <h3 className="font-medium">
                                        Milestones (optional)
                                    </h3>
                                    <Button
                                        type="button"
                                        variant="secondary"
                                        size="sm"
                                        onClick={addMilestone}
                                    >
                                        <Plus className="size-3.5" /> Add
                                        milestone
                                    </Button>
                                </div>
                                {milestones.length === 0 ? (
                                    <p className="text-muted-foreground text-sm">
                                        No milestones. Add one for partial
                                        billing (e.g. 50% upfront).
                                    </p>
                                ) : (
                                    <div className="space-y-3">
                                        {milestones.map((m, i) => (
                                            <div
                                                key={i}
                                                className="grid gap-2 sm:grid-cols-[1fr_140px_160px_auto]"
                                            >
                                                <Input
                                                    name={`milestones[${i}][name]`}
                                                    placeholder="Name (e.g. Upfront)"
                                                    value={m.name}
                                                    onChange={(e) =>
                                                        updateMilestone(
                                                            i,
                                                            'name',
                                                            e.target.value,
                                                        )
                                                    }
                                                />
                                                <Input
                                                    name={`milestones[${i}][amount]`}
                                                    type="number"
                                                    step="0.01"
                                                    min={0}
                                                    placeholder="Amount"
                                                    value={m.amount}
                                                    onChange={(e) =>
                                                        updateMilestone(
                                                            i,
                                                            'amount',
                                                            e.target.value,
                                                        )
                                                    }
                                                />
                                                <Input
                                                    name={`milestones[${i}][due_date]`}
                                                    type="date"
                                                    value={m.due_date}
                                                    onChange={(e) =>
                                                        updateMilestone(
                                                            i,
                                                            'due_date',
                                                            e.target.value,
                                                        )
                                                    }
                                                />
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="icon"
                                                    onClick={() =>
                                                        removeMilestone(i)
                                                    }
                                                >
                                                    <Trash2 className="size-4 text-destructive" />
                                                </Button>
                                            </div>
                                        ))}
                                    </div>
                                )}
                            </section>

                            <section className="grid gap-2">
                                <Label htmlFor="notes">Notes</Label>
                                <Textarea
                                    id="notes"
                                    name="notes"
                                    rows={3}
                                    placeholder="Payment terms, references, etc."
                                />
                                <InputError message={errors.notes} />
                            </section>

                            <div className="border-sidebar-border/70 dark:border-sidebar-border rounded-xl border p-4 bg-muted/20 space-y-1">
                                <Row label="Subtotal" value={fmt(subtotal)} />
                                {discountAmount > 0 && (
                                    <Row
                                        label="Discount"
                                        value={`− ${fmt(discountAmount)}`}
                                    />
                                )}
                                <div className="border-sidebar-border/40 border-t pt-2 mt-2">
                                    <Row
                                        label="Total"
                                        value={fmt(total)}
                                        bold
                                    />
                                </div>
                            </div>

                            <div className="flex gap-3">
                                <Button
                                    disabled={
                                        processing || selectedIds.size === 0
                                    }
                                >
                                    Create draft invoice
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

function Row({
    label,
    value,
    bold,
}: {
    label: string;
    value: string;
    bold?: boolean;
}) {
    return (
        <div
            className={`flex items-center justify-between text-sm ${bold ? 'font-semibold text-base' : ''}`}
        >
            <span>{label}</span>
            <span className="tabular-nums">{value}</span>
        </div>
    );
}

InvoicesCreate.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Projects', href: ProjectController.index() },
    ],
};
