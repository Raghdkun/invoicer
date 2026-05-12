import { Form, Head, Link } from '@inertiajs/react';
import { Pencil, Plus, Trash2 } from 'lucide-react';
import ContractTemplateController from '@/actions/App/Http/Controllers/ContractTemplateController';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import type { ContractTemplate } from '@/types';

type Props = {
    templates: ContractTemplate[];
};

export default function ContractTemplatesIndex({ templates }: Props) {
    return (
        <>
            <Head title="Contract templates" />

            <div className="px-4 py-6 space-y-6">
                <div className="flex items-end justify-between gap-4">
                    <Heading
                        title="Contract templates"
                        description="Reusable contract bodies with placeholders like {{ project.name }}. Built-in Syria template is always available even with no entries here."
                    />
                    <Button asChild>
                        <Link
                            href={ContractTemplateController.create().url}
                        >
                            <Plus className="size-4" /> New template
                        </Link>
                    </Button>
                </div>

                <div className="border-sidebar-border/70 dark:border-sidebar-border rounded-xl border overflow-hidden">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/40 text-muted-foreground">
                            <tr>
                                <th className="px-4 py-3 text-left font-medium">
                                    Name
                                </th>
                                <th className="px-4 py-3 text-left font-medium">
                                    Locale
                                </th>
                                <th className="px-4 py-3 text-left font-medium">
                                    Default
                                </th>
                                <th className="px-4 py-3 text-right font-medium">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {templates.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={4}
                                        className="text-muted-foreground px-4 py-10 text-center"
                                    >
                                        No custom templates yet — the built-in
                                        Syria template is still available when
                                        creating a contract.
                                    </td>
                                </tr>
                            ) : (
                                templates.map((t) => (
                                    <tr
                                        key={t.id}
                                        className="border-sidebar-border/40 border-t"
                                    >
                                        <td className="px-4 py-3 font-medium">
                                            {t.name}
                                        </td>
                                        <td className="text-muted-foreground px-4 py-3 uppercase">
                                            {t.locale}
                                        </td>
                                        <td className="px-4 py-3">
                                            {t.is_default ? 'Yes' : '—'}
                                        </td>
                                        <td className="flex justify-end gap-1 px-4 py-3">
                                            <Button
                                                variant="ghost"
                                                size="sm"
                                                asChild
                                            >
                                                <Link
                                                    href={
                                                        ContractTemplateController.edit(
                                                            t.id,
                                                        ).url
                                                    }
                                                >
                                                    <Pencil className="size-3.5" />
                                                </Link>
                                            </Button>
                                            <Form
                                                {...ContractTemplateController.destroy.form(
                                                    t.id,
                                                )}
                                                onBefore={() =>
                                                    confirm(
                                                        `Delete template "${t.name}"?`,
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
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>
            </div>
        </>
    );
}

ContractTemplatesIndex.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Contract templates', href: ContractTemplateController.index() },
    ],
};
