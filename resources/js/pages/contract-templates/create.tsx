import { Form, Head, Link } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import { useState } from 'react';
import ContractTemplateController from '@/actions/App/Http/Controllers/ContractTemplateController';
import Heading from '@/components/heading';
import { HtmlEditorField } from '@/components/html-editor-field';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { dashboard } from '@/routes';

type Props = { default_body: string };

export default function ContractTemplateCreate({ default_body }: Props) {
    const [locale, setLocale] = useState<'en' | 'ar' | 'mixed'>('mixed');
    const [body, setBody] = useState(default_body);

    return (
        <>
            <Head title="New contract template" />

            <div className="px-4 py-6 space-y-6 max-w-5xl">
                <div className="flex items-center gap-3">
                    <Button variant="ghost" size="icon" asChild>
                        <Link
                            href={ContractTemplateController.index().url}
                        >
                            <ArrowLeft className="size-4" />
                        </Link>
                    </Button>
                    <Heading
                        title="New contract template"
                        description="HTML body with placeholders like {{ project.name }}, {{ client.name }}, {{ dev_team.name }}, {{ features_table }}, {{ total }}."
                    />
                </div>

                <Form
                    {...ContractTemplateController.store.form()}
                    options={{ preserveScroll: true }}
                    className="space-y-6"
                >
                    {({ processing, errors }) => (
                        <>
                            <div className="grid gap-4 sm:grid-cols-[1fr_180px_auto]">
                                <div className="grid gap-2">
                                    <Label htmlFor="name">Name</Label>
                                    <Input id="name" name="name" required />
                                    <InputError message={errors.name} />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="locale">Locale</Label>
                                    <input
                                        type="hidden"
                                        name="locale"
                                        value={locale}
                                    />
                                    <Select
                                        value={locale}
                                        onValueChange={(v) =>
                                            setLocale(v as typeof locale)
                                        }
                                    >
                                        <SelectTrigger className="w-full">
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="en">
                                                English
                                            </SelectItem>
                                            <SelectItem value="ar">
                                                Arabic
                                            </SelectItem>
                                            <SelectItem value="mixed">
                                                Mixed (EN + AR)
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                                <label className="flex items-center gap-2 self-end pb-2 text-sm">
                                    <input
                                        type="checkbox"
                                        name="is_default"
                                        value="1"
                                        className="size-4"
                                    />
                                    Make default
                                </label>
                            </div>

                            <div className="grid gap-2">
                                <div className="flex items-center justify-between">
                                    <Label>Body</Label>
                                    <span className="text-muted-foreground text-xs">
                                        Use placeholders like{' '}
                                        <code className="font-mono">
                                            {'{{ project.name }}'}
                                        </code>
                                        . Switch to Preview to verify layout.
                                    </span>
                                </div>
                                <HtmlEditorField
                                    name="body"
                                    value={body}
                                    onChange={setBody}
                                    highlightPlaceholders
                                    placeholder="Start typing the contract terms..."
                                />
                                <InputError message={errors.body} />
                            </div>

                            <div className="flex items-center gap-3">
                                <Button disabled={processing}>
                                    Create template
                                </Button>
                                <Button variant="ghost" asChild>
                                    <Link
                                        href={
                                            ContractTemplateController.index()
                                                .url
                                        }
                                    >
                                        Cancel
                                    </Link>
                                </Button>
                            </div>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

ContractTemplateCreate.layout = {
    breadcrumbs: [
        { title: 'Dashboard', href: dashboard() },
        { title: 'Contract templates', href: ContractTemplateController.index() },
        { title: 'New', href: ContractTemplateController.create() },
    ],
};
