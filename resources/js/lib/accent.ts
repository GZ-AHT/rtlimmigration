/**
 * Colour accent for a dashboard card or shortcut, chosen from its icon so
 * the same kind of figure looks the same everywhere:
 * green = money received and done, red = needs attention,
 * black = accounts and records, blue = people and information (default).
 */
export type Accent = 'blue' | 'green' | 'red' | 'black';

const GREEN = ['payments', 'task_alt', 'verified', 'check_circle', 'today'];
const RED = [
    'pending_actions',
    'pending',
    'event_repeat',
    'cancel',
    'block',
    'flag',
    'person_off',
    'currency_exchange',
    'priority_high',
    'error',
    'warning',
];
const BLACK = [
    'account_balance',
    'account_balance_wallet',
    'receipt_long',
    'receipt',
    'shield',
    'admin_panel_settings',
];

export function accentFor(icon: string): Accent {
    if (GREEN.includes(icon)) {
        return 'green';
    }

    if (RED.includes(icon)) {
        return 'red';
    }

    return BLACK.includes(icon) ? 'black' : 'blue';
}

/** Soft background and matching text, for icon tiles. */
export const ACCENT_TILE: Record<Accent, string> = {
    blue: 'bg-info-soft text-info',
    green: 'bg-success-soft text-success',
    red: 'bg-danger-soft text-danger',
    black: 'bg-neutral-soft text-foreground',
};

/** The coloured strip along the top of a card. */
export const ACCENT_BORDER: Record<Accent, string> = {
    blue: 'border-t-info',
    green: 'border-t-success',
    red: 'border-t-primary',
    black: 'border-t-foreground',
};
