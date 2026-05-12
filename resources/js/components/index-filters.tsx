import { router } from '@inertiajs/react';
import { Search } from 'lucide-react';
import { useState, type FormEvent } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';

type StatusOption = { value: string; label: string };

type Props = {
    /** Target route URL the filter posts to via GET. */
    action: string;
    initialSearch: string;
    /** When provided, renders a status Select; pass `null`/`undefined` to omit. */
    initialStatus?: string;
    statusOptions?: StatusOption[];
    placeholder?: string;
};

/**
 * Search + optional status filter row for index pages. Submits via Inertia
 * `router.get` with `preserveState` so the table updates without a full
 * navigation flash.
 */
export function IndexFilters({
    action,
    initialSearch,
    initialStatus = '',
    statusOptions,
    placeholder = 'Search...',
}: Props) {
    const [search, setSearch] = useState(initialSearch);
    const [status, setStatus] = useState(initialStatus || 'all');

    const submit = (e?: FormEvent) => {
        e?.preventDefault();
        router.get(
            action,
            {
                search: search || undefined,
                status: status === 'all' ? undefined : status,
            },
            { preserveState: true, replace: true },
        );
    };

    const reset = () => {
        setSearch('');
        setStatus('all');
        router.get(action, {}, { preserveState: true, replace: true });
    };

    return (
        <form
            onSubmit={submit}
            className="flex flex-wrap items-center gap-2 max-w-3xl"
        >
            <div className="relative flex-1 min-w-64">
                <Search className="text-muted-foreground pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2" />
                <Input
                    value={search}
                    onChange={(e) => setSearch(e.target.value)}
                    placeholder={placeholder}
                    className="pl-9"
                />
            </div>
            {statusOptions && (
                <Select
                    value={status}
                    onValueChange={(v) => {
                        setStatus(v);
                        router.get(
                            action,
                            {
                                search: search || undefined,
                                status: v === 'all' ? undefined : v,
                            },
                            { preserveState: true, replace: true },
                        );
                    }}
                >
                    <SelectTrigger className="w-48">
                        <SelectValue placeholder="Status" />
                    </SelectTrigger>
                    <SelectContent>
                        <SelectItem value="all">All statuses</SelectItem>
                        {statusOptions.map((s) => (
                            <SelectItem key={s.value} value={s.value}>
                                {s.label}
                            </SelectItem>
                        ))}
                    </SelectContent>
                </Select>
            )}
            <Button type="submit" variant="secondary">
                Search
            </Button>
            {(search || (statusOptions && status !== 'all')) && (
                <Button type="button" variant="ghost" onClick={reset}>
                    Clear
                </Button>
            )}
        </form>
    );
}
