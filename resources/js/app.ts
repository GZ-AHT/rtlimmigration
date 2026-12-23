import { createInertiaApp, router } from '@inertiajs/vue3';
import PrimeVue from 'primevue/config';
import { defineAsyncComponent } from 'vue';
import { initializeTheme } from '@/composables/useAppearance';
import WebsiteLayout from '@/layouts/WebsiteLayout.vue';
import { initializeFlashToast } from '@/lib/flashToast';
import { primeVueOptions } from '@/lib/primevue';
import { initializeChatWidget } from '@/lib/tawk';

const AuthLayout = defineAsyncComponent(
    () => import('@/layouts/AuthLayout.vue'),
);
const PanelLayout = defineAsyncComponent(
    () => import('@/layouts/PanelLayout.vue'),
);
const SettingsLayout = defineAsyncComponent(
    () => import('@/layouts/settings/Layout.vue'),
);

const appName = import.meta.env.VITE_APP_NAME || 'RTL Immigration';

void createInertiaApp({
    // Website pages send their complete SEO title from the server.
    title: (title) => {
        if (!title) {
            return appName;
        }

        if (
            typeof document !== 'undefined' &&
            document.documentElement.classList.contains('website')
        ) {
            return title;
        }

        return title.includes(' | ') ? title : `${title} - ${appName}`;
    },
    layout: (name) => {
        switch (true) {
            case name.startsWith('website/'):
                return WebsiteLayout;
            case name.startsWith('auth/'):
                return AuthLayout;
            case name.startsWith('settings/'):
                return [PanelLayout, SettingsLayout];
            default:
                // admin/, counselor/, accounts/ and portal/ pages
                return PanelLayout;
        }
    },
    withApp: (app) => {
        app.use(PrimeVue, primeVueOptions);
        app.directive('focus', {
            mounted: (el: HTMLElement, shouldFocus) => {
                if (shouldFocus.value !== false) {
                    el.focus();
                }
            },
        });
    },
    progress: {
        color: '#e80000',
    },
});

// This will set light / dark mode on page load...
initializeTheme();

// Moving between the light-only website (including auth pages) and the panels re-applies the theme.
router.on('navigate', (event) => {
    const website =
        event.detail.page.component.startsWith('website/') ||
        event.detail.page.component.startsWith('auth/');

    if (document.documentElement.classList.contains('website') !== website) {
        document.documentElement.classList.toggle('website', website);
        initializeTheme();
    }
});

// This will listen for flash toast data from the server...
initializeFlashToast();

// This will load the live chat widget for visitors and students...
initializeChatWidget();
