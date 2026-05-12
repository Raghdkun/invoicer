import { Form } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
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
import type { Adjustment, AdjustmentKind, Category, Feature } from '@/types';

type State =
    | { mode: 'create' }
    | { mode: 'edit'; adjustment: Adjustment }
    | null;

type Props = {
    state: State;
    onClose: () => void;
    projectId: number;
    categories: (Omit<Category, 'features'> & { features: Feature[] })[];
};

export function AdjustmentDialog({
    state,
    onClose,
    projectId,
    categories,
}: Props) {
    const isEdit = state?.mode === 'edit';
    const action = isEdit
        ? `/projects/${projectId}/adjustments/${state.adjustment.id}`
        : `/projects/${projectId}/adjustments`;
    const method = isEdit ? 'patch' : 'post';

    const initialKind: AdjustmentKind = isEdit ? state.adjustment.kind : 'add';
    const initialSourceId =
        isEdit && state.adjustment.source_feature_id !== null
            ? String(state.adjustment.source_feature_id)
            : 'none';

    const [kind, setKind] = useState<AdjustmentKind>(initialKind);
    const [sourceFeatureId, setSourceFeatureId] = useState(initialSourceId);

    const allFeatures = categories.flatMap((c) =>
        c.features.map((f) => ({ ...f, categoryName: c.name })),
    );

    const needsSource = kind === 'modify' || kind === 'remove';

    return (
        <Dialog
            open={state !== null}
            onOpenChange={(open) => !open && onClose()}
        >
            <DialogContent className="sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle>
                        {isEdit ? 'Edit adjustment' : 'New adjustment'}
                    </DialogTitle>
                    <DialogDescription>
                        Adjustments are scope changes after the initial invoice
                        — added separately and billed as new invoices. The
                        original scope never mutates.
                    </DialogDescription>
                </DialogHeader>

                <Form
                    key={isEdit ? state.adjustment.id : 'create'}
                    action={action}
                    method={method}
                    onSuccess={onClose}
                    options={{ preserveScroll: true }}
                    className="space-y-4"
                >
                    {({ processing, errors }) => (
                        <>
                            {!isEdit && (
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="kind">Kind</Label>
                                        <input
                                            type="hidden"
                                            name="kind"
                                            value={kind}
                                        />
                                        <Select
                                            value={kind}
                                            onValueChange={(v) =>
                                                setKind(v as AdjustmentKind)
                                            }
                                        >
                                            <SelectTrigger className="w-full">
                                                <SelectValue />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="add">
                                                    Add (new scope)
                                                </SelectItem>
                                                <SelectItem value="modify">
                                                    Modify (change existing)
                                                </SelectItem>
                                                <SelectItem value="remove">
                                                    Remove (credit back)
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                        <InputError message={errors.kind} />
                                    </div>

                                    {needsSource && (
                                        <div className="grid gap-2">
                                            <Label htmlFor="source_feature_id">
                                                Source feature
                                            </Label>
                                            <input
                                                type="hidden"
                                                name="source_feature_id"
                                                value={
                                                    sourceFeatureId === 'none'
                                                        ? ''
                                                        : sourceFeatureId
                                                }
                                            />
                                            <Select
                                                value={sourceFeatureId}
                                                onValueChange={setSourceFeatureId}
                                            >
                                                <SelectTrigger className="w-full">
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="none">
                                                        — Pick a feature —
                                                    </SelectItem>
                                                    {allFeatures.map((f) => (
                                                        <SelectItem
                                                            key={f.id}
                                                            value={String(f.id)}
                                                        >
                                                            {f.categoryName} ·{' '}
                                                            {f.name_en}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                            <InputError
                                                message={
                                                    errors.source_feature_id
                                                }
                                            />
                                        </div>
                                    )}
                                </div>
                            )}

                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="name_en">Name (EN)</Label>
                                    <Input
                                        id="name_en"
                                        name="name_en"
                                        required
                                        defaultValue={
                                            isEdit
                                                ? state.adjustment.name_en
                                                : ''
                                        }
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
                                        defaultValue={
                                            isEdit
                                                ? state.adjustment.name_ar
                                                : ''
                                        }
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
                                        rows={2}
                                        defaultValue={
                                            isEdit
                                                ? state.adjustment
                                                      .description_en ?? ''
                                                : ''
                                        }
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="description_ar">
                                        Description (AR)
                                    </Label>
                                    <Textarea
                                        id="description_ar"
                                        name="description_ar"
                                        rows={2}
                                        dir="rtl"
                                        lang="ar"
                                        defaultValue={
                                            isEdit
                                                ? state.adjustment
                                                      .description_ar ?? ''
                                                : ''
                                        }
                                    />
                                </div>
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="price">
                                    Price (negative for credits)
                                </Label>
                                <Input
                                    id="price"
                                    name="price"
                                    type="number"
                                    step="0.01"
                                    required
                                    defaultValue={
                                        isEdit ? state.adjustment.price : '0'
                                    }
                                />
                                <InputError message={errors.price} />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="notes">Notes</Label>
                                <Textarea
                                    id="notes"
                                    name="notes"
                                    rows={2}
                                    defaultValue={
                                        isEdit
                                            ? state.adjustment.notes ?? ''
                                            : ''
                                    }
                                />
                            </div>

                            <DialogFooter>
                                <DialogClose asChild>
                                    <Button variant="ghost" type="button">
                                        Cancel
                                    </Button>
                                </DialogClose>
                                <Button disabled={processing}>
                                    {isEdit ? 'Save' : 'Record'}
                                </Button>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
