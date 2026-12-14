import { usePage } from '@inertiajs/vue3';
import { onMounted } from 'vue';

type Grecaptcha = {
    ready: (cb: () => void) => void;
    execute: (key: string, options: { action: string }) => Promise<string>;
};

declare global {
    interface Window {
        grecaptcha?: Grecaptcha;
    }
}

let loadedKey: string | null = null;
let loading: Promise<void> | null = null;

function load(siteKey: string): Promise<void> {
    if (loading && loadedKey === siteKey) {
        return loading;
    }

    loadedKey = siteKey;
    loading = new Promise((resolve, reject) => {
        if (window.grecaptcha?.ready) {
            window.grecaptcha.ready(() => resolve());

            return;
        }

        const timer = window.setTimeout(() => {
            loading = null;
            reject(new Error('reCAPTCHA load timed out'));
        }, 6000);

        const done = (fn: () => void) => {
            window.clearTimeout(timer);
            fn();
        };

        const script = document.createElement('script');
        script.src = `https://www.google.com/recaptcha/api.js?render=${encodeURIComponent(siteKey)}`;
        script.async = true;
        script.onload = () => {
            if (!window.grecaptcha?.ready) {
                loading = null;
                done(() => reject(new Error('reCAPTCHA unavailable')));

                return;
            }

            window.grecaptcha.ready(() => done(resolve));
        };
        script.onerror = () => {
            loading = null;
            done(() => reject(new Error('reCAPTCHA failed to load')));
        };
        document.head.appendChild(script);
    });

    return loading;
}

/**
 * Google reCAPTCHA v3 for website forms (System → Settings → Integrations).
 * Preloads on mount so Google can collect normal interaction signals while the
 * visitor completes the form, and resolves `token(action)` on submit.
 */
export function useRecaptcha() {
    const page = usePage();

    function siteKey(): string | null {
        const integrations = (
            page.props.site as Record<string, Record<string, unknown>>
        )?.integrations;
        const key = integrations?.recaptcha_site_key;

        if (
            integrations?.recaptcha_enabled !== true ||
            typeof key !== 'string' ||
            !key
        ) {
            return null;
        }

        return key;
    }

    function preload(): void {
        const key = siteKey();

        if (key) {
            void load(key).catch(() => undefined);
        }
    }

    onMounted(preload);

    async function token(action: string): Promise<string> {
        const key = siteKey();

        if (!key) {
            return '';
        }

        try {
            await load(key);

            return (
                (await Promise.race([
                    window.grecaptcha?.execute(key, { action }) ?? '',
                    new Promise<string>((resolve) =>
                        window.setTimeout(() => resolve(''), 6000),
                    ),
                ])) ?? ''
            );
        } catch {
            return '';
        }
    }

    return { token, preload };
}
