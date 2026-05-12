import { router } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import { toast } from 'sonner';

type Flash = {
    success?: string | null;
    error?: string | null;
    info?: string | null;
};

type PageProps = {
    flash?: Flash;
    errors?: Record<string, string>;
};

/**
 * Surface Laravel session flash messages and validation errors as Sonner
 * toasts. Subscribes to the Inertia router globally — no React context
 * needed — so this hook can mount outside the Inertia <App> tree.
 *
 * Deduplicates messages via a ref keyed by `type:value` so re-renders
 * don't fire the same toast twice, and so an error doesn't cancel a
 * preceding success with the same string.
 */
export function useFlashToasts() {
    const lastShownRef = useRef<string | null>(null);

    useEffect(() => {
        const surface = (props: PageProps | undefined) => {
            if (!props) return;
            const flash = props.flash;
            if (
                flash?.success &&
                lastShownRef.current !== `success:${flash.success}`
            ) {
                toast.success(flash.success);
                lastShownRef.current = `success:${flash.success}`;
            }
            if (
                flash?.error &&
                lastShownRef.current !== `error:${flash.error}`
            ) {
                toast.error(flash.error);
                lastShownRef.current = `error:${flash.error}`;
            }
            if (
                flash?.info &&
                lastShownRef.current !== `info:${flash.info}`
            ) {
                toast.info(flash.info);
                lastShownRef.current = `info:${flash.info}`;
            }

            // Non-field validation errors set via ->withErrors(['email' => ...]).
            const general = props.errors?.email ?? props.errors?.message;
            if (general && lastShownRef.current !== `general:${general}`) {
                toast.error(general);
                lastShownRef.current = `general:${general}`;
            }
        };

        // Initial page load: the Inertia adapter writes the bootstrap page as
        // JSON onto the `#app` element's `data-page` attribute. Parse it.
        try {
            const raw = document.getElementById('app')?.dataset.page;
            if (raw) {
                surface((JSON.parse(raw) as { props: PageProps }).props);
            }
        } catch {
            // Ignore — initial flash is rare; navigations are handled below.
        }

        // Subsequent navigations.
        return router.on('success', (event) => {
            surface(event.detail.page.props as PageProps);
        });
    }, []);
}
