import { Head, Link } from '@inertiajs/react';
import { Home } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { dashboard } from '@/routes';

type Props = { status: number };

const MESSAGES: Record<number, { title: string; description: string }> = {
    403: {
        title: 'Forbidden',
        description: "You don't have access to this page.",
    },
    404: {
        title: 'Not found',
        description:
            "We couldn't find what you were looking for. It may have been moved or deleted.",
    },
    419: {
        title: 'Page expired',
        description: 'Your session expired. Please reload and try again.',
    },
    429: {
        title: 'Too many requests',
        description: 'Slow down a moment — please try again shortly.',
    },
    500: {
        title: 'Server error',
        description: 'Something went wrong on our end. The team has been notified.',
    },
    503: {
        title: 'Be right back',
        description: 'The site is briefly down for maintenance.',
    },
};

export default function GenericError({ status }: Props) {
    const { title, description } = MESSAGES[status] ?? {
        title: 'Something went wrong',
        description: 'Please try again in a moment.',
    };

    return (
        <>
            <Head title={`${status} — ${title}`} />

            <div className="bg-muted/20 flex min-h-screen flex-col items-center justify-center px-6">
                <div className="border-sidebar-border/70 dark:border-sidebar-border bg-background w-full max-w-md rounded-2xl border p-8 text-center shadow-sm">
                    <div className="text-muted-foreground text-sm uppercase tracking-wider">
                        Error {status}
                    </div>
                    <h1 className="mt-2 text-2xl font-semibold tracking-tight">
                        {title}
                    </h1>
                    <p className="text-muted-foreground mt-2 text-sm">
                        {description}
                    </p>
                    <div className="mt-6 flex justify-center gap-2">
                        <Button asChild>
                            <Link href={dashboard().url}>
                                <Home className="size-4" /> Back to dashboard
                            </Link>
                        </Button>
                    </div>
                </div>
            </div>
        </>
    );
}
