/**
 * Forms keep dates as the same strings native inputs use, in local time:
 * "YYYY-MM-DD", "YYYY-MM-DDTHH:mm" or "HH:mm".
 */
export type DateValueType = 'date' | 'datetime' | 'time';

function pad(value: number): string {
    return String(value).padStart(2, '0');
}

export function toDateValue(date: Date, type: DateValueType = 'date'): string {
    const day = `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
    const time = `${pad(date.getHours())}:${pad(date.getMinutes())}`;

    return type === 'date' ? day : type === 'time' ? time : `${day}T${time}`;
}

/** Reads any of those strings back. A date without a time means midnight. */
export function parseDateValue(value: string | null | undefined): Date | null {
    if (!value) {
        return null;
    }

    const time = /^(\d{1,2}):(\d{2})/.exec(value);

    if (time) {
        const today = new Date();
        today.setHours(Number(time[1]), Number(time[2]), 0, 0);

        return today;
    }

    const match = /^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2}))?/.exec(
        value,
    );

    return match
        ? new Date(
              Number(match[1]),
              Number(match[2]) - 1,
              Number(match[3]),
              Number(match[4] ?? 0),
              Number(match[5] ?? 0),
          )
        : null;
}

/** Today plus `days`, as "YYYY-MM-DD" (toISOString would give the UTC day). */
export function dateKey(days: number): string {
    const date = new Date();
    date.setDate(date.getDate() + days);

    return toDateValue(date);
}

/** A local "YYYY-MM-DDTHH:mm" as UTC, so the server stores the right moment. */
export function localToIso(value: string): string | null {
    return value ? new Date(value).toISOString() : null;
}
