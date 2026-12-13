import type { Directive } from 'vue';
import type { ChatWidgetConfig } from '@/lib/tawk';
import type { Auth } from '@/types/auth';
import type {
    AppNotification,
    CurrentArea,
    PanelNavGroup,
} from '@/types/panel';

// Extend ImportMeta interface for Vite...
declare module 'vite/client' {
    interface ImportMetaEnv {
        readonly VITE_APP_NAME: string;
        [key: string]: string | boolean | undefined;
    }

    interface ImportMeta {
        readonly env: ImportMetaEnv;
        readonly glob: <T>(pattern: string) => Record<string, () => Promise<T>>;
    }
}

declare module '@inertiajs/core' {
    export interface InertiaConfig {
        sharedPageProps: {
            name: string;
            auth: Auth;
            area: CurrentArea | null;
            navigation: PanelNavGroup[];
            notifications: { unread: number; recent: AppNotification[] } | null;
            chat: ChatWidgetConfig | null;
            /** Floating chat button and panel in the dashboards; null when off or not for this user. */
            floatingChat: {
                mode: 'staff' | 'student';
                unread: number;
                position: { side: 'left' | 'right'; x: number; y: number };
                urls: {
                    summary: string;
                    thread: string;
                    messages: string;
                    send: string;
                    open: string;
                };
            } | null;
            /** Website chat popup: on for visitors and students while website chat is enabled. */
            guestChat: boolean;
            site: Record<string, Record<string, unknown>>;
            /** Scroll animation settings and ticker messages (Website CMS). */
            scrollAnimation: import('@/lib/scrollAnimation').ScrollAnimationConfig;
            /** Public website pages only (ShareWebsiteData). */
            menus?: import('@/types/website').SiteMenus;
            siteMedia?: Record<
                | 'logo'
                | 'logo_light'
                | 'logo_mobile'
                | 'favicon'
                | 'apple_icon',
                import('@/types/website').SiteImage | null
            > & {
                payment_logos: import('@/types/website').SiteImage[];
                footer_banner: import('@/types/website').SiteImage | null;
            };
            sidebarOpen: boolean;
            [key: string]: unknown;
        };
    }
}

declare module 'vue' {
    interface GlobalDirectives {
        vFocus: Directive<HTMLElement, boolean | undefined>;
    }

    interface ComponentCustomProperties {
        $inertia: typeof Router;
        $page: Page;
        $headManager: ReturnType<typeof createHeadManager>;
    }
}
