import { Head, Link, router } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
import Heading from '@/components/heading';
import { IndexFilters } from '@/components/index-filters';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';
import type { Paginated, Project } from '@/types';

type Props = {
    projects: Paginated<Project>;
    filters: { search: string };
};

export default function ProjectsIndex({ projects, filters }: Props) {
    return (
        <>
            <Head title="Projects" />

            <div className="px-4 py-6 space-y-6">
                <div className="flex items-end justify-between gap-4">
                    <Heading
                        title="Projects"
                        description="Scope, price, and invoice your engagements."
                    />
                    <Button asChild>
                        <Link href={ProjectController.create().url}>
                            <Plus className="size-4" /> New project
                        </Link>
                    </Button>
                </div>

                <IndexFilters
                    action={ProjectController.index().url}
                    initialSearch={filters.search}
                    placeholder="Search by project name"
                />

                <div className="border-sidebar-border/70 dark:border-sidebar-border rounded-xl border overflow-hidden">
                    <table className="w-full text-sm">
                        <thead className="bg-muted/40 text-muted-foreground">
                            <tr>
                                <th className="px-4 py-3 text-left font-medium">
                                    Name
                                </th>
                                <th className="px-4 py-3 text-left font-medium">
                                    Clients
                                </th>
                                <th className="px-4 py-3 text-left font-medium">
                                    Categories
                                </th>
                                <th className="px-4 py-3 text-left font-medium">
                                    Currency
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {projects.data.length === 0 ? (
                                <tr>
                                    <td
                                        colSpan={4}
                                        className="text-muted-foreground px-4 py-10 text-center"
                                    >
                                        No projects yet. Create one to start
                                        scoping work.
                                    </td>
                                </tr>
                            ) : (
                                projects.data.map((project) => (
                                    <tr
                                        key={project.id}
                                        className="border-sidebar-border/40 border-t"
                                    >
                                        <td className="px-4 py-3 font-medium">
                                            <Link
                                                href={
                                                    ProjectController.show(
                                                        project.id,
                                                    ).url
                                                }
                                                className="hover:underline"
                                            >
                                                {project.name}
                                            </Link>
                                        </td>
                                        <td className="text-muted-foreground px-4 py-3">
                                            {project.clients
                                                ?.map((c) => c.name)
                                                .join(', ') || '—'}
                                        </td>
                                        <td className="text-muted-foreground px-4 py-3">
                                            {project.categories_count ?? 0}
                                        </td>
                                        <td className="text-muted-foreground px-4 py-3">
                                            {project.currency}
                                        </td>
                                    </tr>
                                ))
                            )}
                        </tbody>
                    </table>
                </div>

                {projects.last_page > 1 && (
                    <div className="text-muted-foreground flex items-center justify-between text-sm">
                        <span>
                            Showing {projects.from ?? 0}–{projects.to ?? 0} of{' '}
                            {projects.total}
                        </span>
                        <div className="flex gap-2">
                            {projects.links.map((link, idx) => (
                                <Button
                                    key={idx}
                                    variant={link.active ? 'default' : 'ghost'}
                                    size="sm"
                                    disabled={!link.url}
                                    onClick={() =>
                                        link.url && router.visit(link.url)
                                    }
                                    dangerouslySetInnerHTML={{
                                        __html: link.label,
                                    }}
                                />
                            ))}
                        </div>
                    </div>
                )}
            </div>
        </>
    );
}

ProjectsIndex.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Projects', href: ProjectController.index() },
    ],
};
