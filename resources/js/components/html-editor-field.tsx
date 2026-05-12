import { Columns2, Eye, PencilLine } from 'lucide-react';
import { useState } from 'react';
import { HtmlPreview } from '@/components/html-preview';
import { RichEditor } from '@/components/rich-editor';
import { Tabs, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { cn } from '@/lib/utils';

type Mode = 'edit' | 'preview' | 'split';

type Props = {
    /** Form-field name for Inertia <Form> autoserialization. */
    name: string;
    value: string;
    onChange: (html: string) => void;
    /** Hint shown inside the editor when empty. */
    placeholder?: string;
    /** When true, render literal `{{ var.path }}` tokens with a styled badge in the preview. */
    highlightPlaceholders?: boolean;
    /** RTL mode for the editor body (Arabic-first templates). */
    rtl?: boolean;
    minHeight?: number;
    className?: string;
};

/**
 * Pairs the rich-text editor with a live preview. Hidden `<input type="hidden">`
 * keeps the rendered HTML on the form payload so any `<Form>` ancestor sends
 * it via FormData without extra wiring.
 *
 * Three view modes — edit-only, preview-only, and split — toggled via tabs.
 */
export function HtmlEditorField({
    name,
    value,
    onChange,
    placeholder,
    highlightPlaceholders,
    rtl,
    minHeight = 320,
    className,
}: Props) {
    const [mode, setMode] = useState<Mode>('edit');

    return (
        <div className={cn('space-y-2', className)}>
            <input type="hidden" name={name} value={value} />

            <div className="flex items-center justify-end">
                <Tabs value={mode} onValueChange={(v) => setMode(v as Mode)}>
                    <TabsList>
                        <TabsTrigger value="edit">
                            <PencilLine /> Edit
                        </TabsTrigger>
                        <TabsTrigger value="split">
                            <Columns2 /> Split
                        </TabsTrigger>
                        <TabsTrigger value="preview">
                            <Eye /> Preview
                        </TabsTrigger>
                    </TabsList>
                </Tabs>
            </div>

            {mode === 'edit' && (
                <RichEditor
                    value={value}
                    onChange={onChange}
                    placeholder={placeholder}
                    minHeight={minHeight}
                    rtl={rtl}
                />
            )}

            {mode === 'preview' && (
                <HtmlPreview
                    html={value}
                    minHeight={minHeight}
                    highlightPlaceholders={highlightPlaceholders}
                />
            )}

            {mode === 'split' && (
                <div className="grid gap-3 lg:grid-cols-2">
                    <RichEditor
                        value={value}
                        onChange={onChange}
                        placeholder={placeholder}
                        minHeight={minHeight}
                        rtl={rtl}
                    />
                    <HtmlPreview
                        html={value}
                        minHeight={minHeight}
                        highlightPlaceholders={highlightPlaceholders}
                    />
                </div>
            )}
        </div>
    );
}
