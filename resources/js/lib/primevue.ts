import { definePreset } from '@primeuix/themes';
import base from '@primeuix/themes/aura/base';
import button from '@primeuix/themes/aura/button';
import datepicker from '@primeuix/themes/aura/datepicker';
import inputtext from '@primeuix/themes/aura/inputtext';
import { defaultOptions } from 'primevue/config';
import type { PrimeVueConfiguration } from 'primevue/config';

/**
 * PrimeVue is used for the date and time picker only, so the theme carries just
 * the parts it needs. Stay on PrimeVue 4: it is MIT, version 5 needs a licence key.
 */
const preset = definePreset(
    { ...base, components: { button, datepicker, inputtext } },
    {
        semantic: {
            primary: {
                50: '{red.50}',
                100: '{red.100}',
                200: '{red.200}',
                300: '{red.300}',
                400: '{red.400}',
                500: '{red.500}',
                600: '{red.600}',
                700: '{red.700}',
                800: '{red.800}',
                900: '{red.900}',
                950: '{red.950}',
            },
            colorScheme: {
                light: {
                    primary: {
                        color: 'var(--primary)',
                        contrastColor: '#ffffff',
                        hoverColor: 'var(--primary)',
                        activeColor: 'var(--primary)',
                    },
                },
                dark: {
                    primary: {
                        color: 'var(--primary)',
                        contrastColor: '#ffffff',
                        hoverColor: 'var(--primary)',
                        activeColor: 'var(--primary)',
                    },
                },
            },
        },
    },
);

export const primeVueOptions: PrimeVueConfiguration = {
    locale: {
        ...defaultOptions.locale,
        am: 'AM',
        pm: 'PM',
    } as PrimeVueConfiguration['locale'],
    theme: {
        preset,
        options: {
            darkModeSelector: '.dark',
            // Below Tailwind's utilities, so classes can restyle the picker.
            cssLayer: {
                name: 'primevue',
                order: 'theme, base, primevue, components, utilities',
            },
        },
    },
};
