import Link from '@tiptap/extension-link';
import Placeholder from '@tiptap/extension-placeholder';
import { EditorContent, useEditor, type Editor } from '@tiptap/react';
import StarterKit from '@tiptap/starter-kit';
import {
    Bold,
    Code,
    Heading1,
    Heading2,
    Heading3,
    Italic,
    Link2,
    List,
    ListOrdered,
    Pilcrow,
    Quote,
    Redo,
    Strikethrough,
    Undo,
} from 'lucide-react';
import { useEffect } from 'react';
import { Button } from '@/components/ui/button';
import { Separator } from '@/components/ui/separator';
import { cn } from '@/lib/utils';

type Props = {
    value: string;
    onChange: (html: string) => void;
    placeholder?: string;
    className?: string;
    minHeight?: number;
    /** Render in right-to-left mode (useful for Arabic-first contracts). */
    rtl?: boolean;
};

/**
 * shadcn-styled TipTap editor. Headless ProseMirror under the hood; emits
 * HTML via `onChange`. The HTML matches what's rendered in `<HtmlPreview />`,
 * the contract PDF, and the portal display — all use the `prose` classes
 * from Tailwind Typography.
 */
export function RichEditor({
    value,
    onChange,
    placeholder,
    className,
    minHeight = 280,
    rtl = false,
}: Props) {
    const editor = useEditor({
        extensions: [
            StarterKit.configure({
                heading: { levels: [1, 2, 3] },
            }),
            Link.configure({
                openOnClick: false,
                autolink: true,
                HTMLAttributes: { rel: 'noreferrer', target: '_blank' },
            }),
            Placeholder.configure({
                placeholder:
                    placeholder ?? 'Write content. Use the toolbar to format.',
            }),
        ],
        content: value,
        editorProps: {
            attributes: {
                class: cn(
                    'prose prose-sm dark:prose-invert max-w-none focus:outline-none',
                    'min-h-[var(--rich-min-height)] px-4 py-3',
                    rtl ? 'text-right' : '',
                ),
                dir: rtl ? 'rtl' : 'ltr',
                style: `--rich-min-height: ${minHeight}px`,
            },
        },
        onUpdate: ({ editor: e }) => {
            onChange(e.getHTML());
        },
    });

    // Keep the editor in sync when `value` changes externally (e.g. template switch).
    useEffect(() => {
        if (!editor) return;
        if (editor.getHTML() === value) return;
        editor.commands.setContent(value || '', { emitUpdate: false });
    }, [editor, value]);

    if (!editor) {
        return null;
    }

    return (
        <div
            className={cn(
                'border-input bg-background overflow-hidden rounded-md border',
                'focus-within:border-ring focus-within:ring-ring/50 focus-within:ring-[3px]',
                className,
            )}
        >
            <Toolbar editor={editor} />
            <EditorContent editor={editor} />
        </div>
    );
}

function Toolbar({ editor }: { editor: Editor }) {
    return (
        <div className="bg-muted/40 border-input flex flex-wrap items-center gap-1 border-b px-2 py-1.5">
            <ToolBtn
                editor={editor}
                cmd={(e) => e.chain().focus().setParagraph().run()}
                active={editor.isActive('paragraph')}
                label="Paragraph"
            >
                <Pilcrow className="size-3.5" />
            </ToolBtn>
            <ToolBtn
                editor={editor}
                cmd={(e) =>
                    e.chain().focus().toggleHeading({ level: 1 }).run()
                }
                active={editor.isActive('heading', { level: 1 })}
                label="Heading 1"
            >
                <Heading1 className="size-3.5" />
            </ToolBtn>
            <ToolBtn
                editor={editor}
                cmd={(e) =>
                    e.chain().focus().toggleHeading({ level: 2 }).run()
                }
                active={editor.isActive('heading', { level: 2 })}
                label="Heading 2"
            >
                <Heading2 className="size-3.5" />
            </ToolBtn>
            <ToolBtn
                editor={editor}
                cmd={(e) =>
                    e.chain().focus().toggleHeading({ level: 3 }).run()
                }
                active={editor.isActive('heading', { level: 3 })}
                label="Heading 3"
            >
                <Heading3 className="size-3.5" />
            </ToolBtn>

            <Separator orientation="vertical" className="mx-1 h-5" />

            <ToolBtn
                editor={editor}
                cmd={(e) => e.chain().focus().toggleBold().run()}
                active={editor.isActive('bold')}
                label="Bold"
            >
                <Bold className="size-3.5" />
            </ToolBtn>
            <ToolBtn
                editor={editor}
                cmd={(e) => e.chain().focus().toggleItalic().run()}
                active={editor.isActive('italic')}
                label="Italic"
            >
                <Italic className="size-3.5" />
            </ToolBtn>
            <ToolBtn
                editor={editor}
                cmd={(e) => e.chain().focus().toggleStrike().run()}
                active={editor.isActive('strike')}
                label="Strikethrough"
            >
                <Strikethrough className="size-3.5" />
            </ToolBtn>
            <ToolBtn
                editor={editor}
                cmd={(e) => e.chain().focus().toggleCode().run()}
                active={editor.isActive('code')}
                label="Inline code"
            >
                <Code className="size-3.5" />
            </ToolBtn>

            <Separator orientation="vertical" className="mx-1 h-5" />

            <ToolBtn
                editor={editor}
                cmd={(e) => e.chain().focus().toggleBulletList().run()}
                active={editor.isActive('bulletList')}
                label="Bullet list"
            >
                <List className="size-3.5" />
            </ToolBtn>
            <ToolBtn
                editor={editor}
                cmd={(e) => e.chain().focus().toggleOrderedList().run()}
                active={editor.isActive('orderedList')}
                label="Numbered list"
            >
                <ListOrdered className="size-3.5" />
            </ToolBtn>
            <ToolBtn
                editor={editor}
                cmd={(e) => e.chain().focus().toggleBlockquote().run()}
                active={editor.isActive('blockquote')}
                label="Quote"
            >
                <Quote className="size-3.5" />
            </ToolBtn>
            <ToolBtn
                editor={editor}
                cmd={(e) => {
                    const url = window.prompt('Link URL', 'https://');
                    if (!url) return;
                    e.chain()
                        .focus()
                        .extendMarkRange('link')
                        .setLink({ href: url })
                        .run();
                }}
                active={editor.isActive('link')}
                label="Link"
            >
                <Link2 className="size-3.5" />
            </ToolBtn>

            <Separator orientation="vertical" className="mx-1 h-5" />

            <ToolBtn
                editor={editor}
                cmd={(e) => e.chain().focus().undo().run()}
                disabled={!editor.can().chain().focus().undo().run()}
                label="Undo"
            >
                <Undo className="size-3.5" />
            </ToolBtn>
            <ToolBtn
                editor={editor}
                cmd={(e) => e.chain().focus().redo().run()}
                disabled={!editor.can().chain().focus().redo().run()}
                label="Redo"
            >
                <Redo className="size-3.5" />
            </ToolBtn>
        </div>
    );
}

function ToolBtn({
    editor,
    cmd,
    active,
    disabled,
    label,
    children,
}: {
    editor: Editor;
    cmd: (editor: Editor) => void;
    active?: boolean;
    disabled?: boolean;
    label: string;
    children: React.ReactNode;
}) {
    return (
        <Button
            type="button"
            variant="ghost"
            size="sm"
            disabled={disabled}
            onClick={() => cmd(editor)}
            aria-label={label}
            title={label}
            className={cn(
                'h-7 w-7 p-0',
                active ? 'bg-muted text-foreground' : 'text-muted-foreground',
            )}
        >
            {children}
        </Button>
    );
}
