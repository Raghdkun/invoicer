import { Link } from '@inertiajs/react';
import {
    BookOpen,
    Briefcase,
    FileSignature,
    FileText,
    FolderGit2,
    LayoutGrid,
    ScrollText,
    Users,
} from 'lucide-react';
import ClientController from '@/actions/App/Http/Controllers/ClientController';
import ContractController from '@/actions/App/Http/Controllers/ContractController';
import ContractTemplateController from '@/actions/App/Http/Controllers/ContractTemplateController';
import InvoiceController from '@/actions/App/Http/Controllers/InvoiceController';
import ProjectController from '@/actions/App/Http/Controllers/ProjectController';
import AppLogo from '@/components/app-logo';
import { NavFooter } from '@/components/nav-footer';
import { NavMain } from '@/components/nav-main';
import { NavUser } from '@/components/nav-user';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';

const mainNavItems: NavItem[] = [
    {
        title: 'Dashboard',
        href: dashboard(),
        icon: LayoutGrid,
    },
    {
        title: 'Projects',
        href: ProjectController.index(),
        icon: Briefcase,
    },
    {
        title: 'Invoices',
        href: InvoiceController.index(),
        icon: FileText,
    },
    {
        title: 'Contracts',
        href: ContractController.index(),
        icon: FileSignature,
    },
    {
        title: 'Templates',
        href: ContractTemplateController.index(),
        icon: ScrollText,
    },
    {
        title: 'Clients',
        href: ClientController.index(),
        icon: Users,
    },
];

const footerNavItems: NavItem[] = [
    {
        title: 'Repository',
        href: 'https://github.com/laravel/react-starter-kit',
        icon: FolderGit2,
    },
    {
        title: 'Documentation',
        href: 'https://laravel.com/docs/starter-kits#react',
        icon: BookOpen,
    },
];

export function AppSidebar() {
    return (
        <Sidebar collapsible="icon" variant="inset">
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton size="lg" asChild>
                            <Link href={dashboard()} prefetch>
                                <AppLogo />
                            </Link>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <NavMain items={mainNavItems} />
            </SidebarContent>

            <SidebarFooter>
                <NavFooter items={footerNavItems} className="mt-auto" />
                <NavUser />
            </SidebarFooter>
        </Sidebar>
    );
}
