<?php

namespace App\Support\Chat;

/**
 * The meeting link staff keep on a conversation and send to the student.
 * Only https Zoom and Google Meet addresses are accepted, so the chat never
 * offers a link to anywhere else. Mirrored in resources/js/lib/meetingLink.ts.
 */
class MeetingLink
{
    public const MAX_LENGTH = 500;

    /** The cleaned link, or null when it is not a Zoom or Google Meet address. */
    public static function normalize(?string $value): ?string
    {
        $value = trim((string) $value);

        if ($value === '' || strlen($value) > self::MAX_LENGTH || preg_match('/[\s<>"\']/', $value) === 1) {
            return null;
        }

        $parts = parse_url($value);

        if ($parts === false || strtolower($parts['scheme'] ?? '') !== 'https' || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return null;
        }

        $host = strtolower($parts['host'] ?? '');
        $path = $parts['path'] ?? '';

        $zoom = $host === 'zoom.us' || str_ends_with($host, '.zoom.us');
        $meet = $host === 'meet.google.com';

        if (! ($zoom || $meet) || strlen(trim($path, '/')) < 3) {
            return null;
        }

        return $value;
    }
}
