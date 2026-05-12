import { cn } from '@/lib/utils';

type Props = {
    html: string;
    className?: string;
    minHeight?: number;
    /** Highlight literal `{{ placeholder }}` tokens in the preview. */
    highlightPlaceholders?: boolean;
};

/**
 * Read-only render of HTML inside `prose` classes. Mirrors the styling used
 * in the contract PDF and the client portal so what authors see here
 * matches what gets delivered.
 *
 * `highlightPlaceholders` wraps literal `{{ var.path }}` tokens in a styled
 * span so authors can see at a glance which fields will be filled at
 * contract-creation time.
 */
export function HtmlPreview({
    html,
    className,
    minHeight = 280,
    highlightPlaceholders = false,
}: Props) {
    const rendered = highlightPlaceholders ? markPlaceholders(html) : html;

    return (
        <div
            className={cn(
                'border-input bg-muted/20 overflow-auto rounded-md border px-4 py-3',
                'prose prose-sm dark:prose-invert max-w-none',
                className,
            )}
            style={{ minHeight }}
            dangerouslySetInnerHTML={{ __html: rendered }}
        />
    );
}

function markPlaceholders(html: string): string {
    return html.replace(
        /\{\{\s*([\w.]+)\s*\}\}/g,
        (_match, name) =>
            `<span class="inline-block rounded bg-amber-100 px-1 text-amber-900 dark:bg-amber-900/40 dark:text-amber-200 not-prose font-mono text-xs">{{ ${name} }}</span>`,
    );
}
