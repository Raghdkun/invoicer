import { Head } from '@inertiajs/react';
import { Download } from 'lucide-react';
import { PortalLayout } from '@/layouts/portal-layout';
import type { Category, Feature, Project, Team } from '@/types';

type Props = {
    project: Omit<Project, 'categories'> & {
        team: Pick<Team, 'id' | 'name' | 'profile_legal_name'>;
        categories: (Omit<Category, 'features'> & { features: Feature[] })[];
    };
    subtotals: Record<number, number>;
    total: number;
    pdf_url: string;
};

export default function PortalProject({
    project,
    subtotals,
    total,
    pdf_url,
}: Props) {
    const fmt = (n: number) =>
        new Intl.NumberFormat('en-US', {
            style: 'currency',
            currency: project.currency,
        }).format(n);

    const providerName =
        project.team.profile_legal_name ?? project.team.name;

    return (
        <PortalLayout
            title={project.name}
            subtitle="Project scope"
            providerName={providerName}
        >
            <Head title={`${project.name} — Scope`} />

            <div className="flex items-start justify-between gap-4">
                <div>
                    <h1 className="text-2xl font-semibold tracking-tight">
                        {project.name}
                    </h1>
                    {project.description && (
                        <p className="text-muted-foreground mt-1 max-w-2xl text-sm">
                            {project.description}
                        </p>
                    )}
                </div>
                <a
                    href={pdf_url}
                    target="_blank"
                    rel="noreferrer"
                    className="border-sidebar-border/70 dark:border-sidebar-border hover:bg-muted/50 inline-flex h-9 items-center gap-2 rounded-md border bg-background px-3 text-sm font-medium"
                >
                    <Download className="size-4" /> Download PDF
                </a>
            </div>

            <div className="mt-8 space-y-4">
                {project.categories.length === 0 ? (
                    <div className="border-sidebar-border/70 dark:border-sidebar-border text-muted-foreground rounded-xl border bg-background px-6 py-10 text-center">
                        Nothing scoped yet.
                    </div>
                ) : (
                    project.categories.map((category) => (
                        <section
                            key={category.id}
                            className="border-sidebar-border/70 dark:border-sidebar-border overflow-hidden rounded-xl border bg-background"
                        >
                            <header className="bg-muted/40 flex items-center justify-between px-4 py-3">
                                <div>
                                    <h2 className="font-medium">
                                        {category.name}
                                    </h2>
                                    {category.description && (
                                        <p className="text-muted-foreground text-sm">
                                            {category.description}
                                        </p>
                                    )}
                                </div>
                                <span className="tabular-nums text-sm font-medium">
                                    {fmt(subtotals[category.id] ?? 0)}
                                </span>
                            </header>
                            {category.features.length === 0 ? (
                                <p className="text-muted-foreground px-4 py-6 text-center text-sm">
                                    No features yet.
                                </p>
                            ) : (
                                <ul className="divide-sidebar-border/40 divide-y">
                                    {category.features.map((feature) => (
                                        <li
                                            key={feature.id}
                                            className="flex items-start justify-between gap-4 px-4 py-3 text-sm"
                                        >
                                            <div>
                                                <div className="flex items-center gap-2">
                                                    <span className="font-medium">
                                                        {feature.name_en}
                                                    </span>
                                                    <span
                                                        className="text-muted-foreground"
                                                        dir="rtl"
                                                        lang="ar"
                                                    >
                                                        {feature.name_ar}
                                                    </span>
                                                </div>
                                                {feature.description_en && (
                                                    <p className="text-muted-foreground mt-1 text-xs">
                                                        {feature.description_en}
                                                    </p>
                                                )}
                                            </div>
                                            <span className="tabular-nums">
                                                {fmt(parseFloat(feature.price))}
                                            </span>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </section>
                    ))
                )}
            </div>

            <div className="border-sidebar-border/70 dark:border-sidebar-border mt-6 flex items-center justify-between rounded-xl border bg-background px-6 py-4">
                <span className="font-medium">Total</span>
                <span className="text-xl font-semibold tabular-nums">
                    {fmt(total)}
                </span>
            </div>
        </PortalLayout>
    );
}

