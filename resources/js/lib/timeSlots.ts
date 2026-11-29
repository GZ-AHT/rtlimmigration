import type { Option } from '@/types';

const STEP_MINUTES = 30;

function pad(value: number): string {
    return String(value).padStart(2, '0');
}

/** Today plus `days`, as a local "YYYY-MM-DD" (toISOString would give UTC). */
export function dateKey(days: number): string {
    const date = new Date();
    date.setDate(date.getDate() + days);

    return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
}

/**
 * Half-hour choices for a day. Future follow-ups are offered from 7 AM to
 * 10 PM; past contacts may have happened at any hour.
 */
export function timeSlots(date: string, mode: 'past' | 'future'): Option[] {
    const [first, last] =
        mode === 'future' ? [7 * 60, 22 * 60] : [0, 23 * 60 + 30];
    const now = Date.now();
    const slots: Option[] = [];

    for (let minutes = first; minutes <= last; minutes += STEP_MINUTES) {
        const hour = Math.floor(minutes / 60);
        const value = `${pad(hour)}:${pad(minutes % 60)}`;

        if (date) {
            const at = new Date(`${date}T${value}`).getTime();

            if (mode === 'future' ? at <= now : at > now) {
                continue;
            }
        }

        slots.push({
            value,
            label: `${hour % 12 || 12}:${pad(minutes % 60)} ${hour < 12 ? 'AM' : 'PM'}`,
        });
    }

    return slots;
}

/** A local "YYYY-MM-DDTHH:mm" as UTC, so the server stores the right moment. */
export function localToIso(value: string): string | null {
    return value ? new Date(value).toISOString() : null;
}
