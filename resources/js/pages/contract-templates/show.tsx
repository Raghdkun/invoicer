import { Head, Link } from '@inertiajs/react';
import { ArrowLeft, Pencil } from 'lucide-react';
import ContractTemplateController from '@/actions/App/Http/Controllers/ContractTemplateController';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import type { ContractTemplate } from '@/types';

type Props = { template: ContractTemplate };

export default function ContractTemplateShow({ template }: Props) {
    return (
        <>
            <Head title={template.name} />

            <div className="px-4 py-6 space-y-6 max-w-5xl">
                <div className="flex items-start justify-between gap-4">
                    <div className="flex items-center gap-3">
                        <Button variant="ghost" size="icon" asChild>
                            <Link
                                href={ContractTemplateController.index().url}
                            >
                                <ArrowLeft className="size-4" />
                            </Link>
                        </Button>
                        <Heading
                            title={template.name}
                            description={`Locale: ${template.locale.toUpperCase()} · ${template.is_default ? 'Default' : 'Custom'}`}
                        />
                    </div>
                    <Button asChild>
                        <Link
                            href={
                                ContractTemplateController.edit(template.id).url
                            }
                        >
                            <Pencil className="size-4" /> Edit
                        </Link>
                    </Button>
                </div>

                <pre className="border-sidebar-border/70 dark:border-sidebar-border overflow-auto rounded-xl border bg-muted/20 p-4 text-xs whitespace-pre-wrap">
                    {template.body}
                </pre>
            </div>
        </>
    );
}

ContractTemplateShow.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Contract templates', href: ContractTemplateController.index() },
    ],
};
