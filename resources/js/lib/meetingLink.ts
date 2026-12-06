/**
 * Zoom and Google Meet links in chat. Mirrors App\Support\Chat\MeetingLink:
 * only https links on zoom.us (and its subdomains) or meet.google.com count,
 * so the chat never turns a link to anywhere else into a clickable one.
 */
export type TextPart = { text: string; link: string | null };

export function isMeetingLink(value: string): boolean {
    let url: URL;

    try {
        url = new URL(value.trim());
    } catch {
        return false;
    }

    const host = url.hostname.toLowerCase();
    const known =
        host === 'zoom.us' ||
        host.endsWith('.zoom.us') ||
        host === 'meet.google.com';

    return (
        url.protocol === 'https:' &&
        known &&
        url.username === '' &&
        url.password === '' &&
        url.port === '' &&
        url.pathname.replace(/\//g, '').length >= 3
    );
}

/** Splits a message into plain text and meeting links, keeping every character. */
export function splitMeetingLinks(text: string): TextPart[] {
    const parts: TextPart[] = [];
    let last = 0;

    for (const match of text.matchAll(/https:\/\/[^\s<>"']+/gi)) {
        // Punctuation that ends a sentence is not part of the link.
        const link = match[0].replace(/[.,;:!?)\]]+$/, '');
        const start = match.index ?? 0;

        if (!isMeetingLink(link)) {
            continue;
        }

        if (start > last) {
            parts.push({ text: text.slice(last, start), link: null });
        }

        parts.push({ text: link, link });
        last = start + link.length;
    }

    if (last < text.length) {
        parts.push({ text: text.slice(last), link: null });
    }

    return parts;
}
