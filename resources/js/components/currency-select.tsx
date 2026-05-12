import { useState } from 'react';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { CURRENCIES } from '@/lib/currencies';

type Props = {
    /** Form input name; a hidden input mirrors the value for FormData. */
    name?: string;
    defaultValue?: string;
    value?: string;
    onChange?: (code: string) => void;
    className?: string;
};

/**
 * shadcn Select wrapping a curated currency list. Pairs a hidden input with
 * the same `name` so Inertia <Form> autoserialization picks up the value.
 */
export function CurrencySelect({
    name = 'currency',
    defaultValue,
    value,
    onChange,
    className,
}: Props) {
    const isControlled = value !== undefined;
    const [internal, setInternal] = useState(defaultValue ?? 'USD');
    const current = isControlled ? value : internal;

    const handle = (code: string) => {
        if (!isControlled) {
            setInternal(code);
        }
        onChange?.(code);
    };

    return (
        <>
            <input type="hidden" name={name} value={current} />
            <Select value={current} onValueChange={handle}>
                <SelectTrigger className={className ?? 'w-full'}>
                    <SelectValue />
                </SelectTrigger>
                <SelectContent>
                    {CURRENCIES.map((c) => (
                        <SelectItem key={c.code} value={c.code}>
                            {c.label}
                        </SelectItem>
                    ))}
                </SelectContent>
            </Select>
        </>
    );
}
