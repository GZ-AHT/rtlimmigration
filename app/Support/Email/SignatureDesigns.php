<?php

namespace App\Support\Email;

use App\Models\User;
use App\Support\Content\RichText;
use Illuminate\Support\Facades\Storage;

/**
 * The ready-made email signature templates, and the custom (rich text)
 * signature. Layouts use tables and inline styles because mail apps ignore
 * style sheets. Everything typed by the user is escaped here.
 */
class SignatureDesigns
{
    public const TEMPLATES = [
        'photo' => ['label' => 'Photo and divider', 'photo' => true],
        'accent' => ['label' => 'Red accent line', 'photo' => true],
        'stacked' => ['label' => 'Photo on top', 'photo' => true],
        'compact' => ['label' => 'Compact, no photo', 'photo' => false],
    ];

    public const MAX_LOCATIONS = 5;

    private const RED = '#d71920';

    private const INK = '#191b20';

    /** Where a user's signature pictures are kept on the public disk. */
    public static function folder(User $user): string
    {
        return 'email-signatures/'.$user->id;
    }

    /**
     * Starting values for a new signature.
     *
     * @return array<string, mixed>
     */
    public static function defaults(User $user): array
    {
        return [
            'name' => $user->name,
            'job_title' => '',
            'company' => 'RTL Immigration & Visa Advisory',
            'phones' => '+8809617-100500',
            'email' => $user->email,
            'website' => '',
            'locations' => [
                ['label' => 'BD', 'address' => '50, Gulshan Commercial Area, Gulshan 1, Dhaka-1212'],
                ['label' => 'UAE', 'address' => 'Level 3B, Gate A5, Dubai International Stadium, Sports City'],
                ['label' => 'AUS', 'address' => '313/480 Collins St, Melbourne VIC 3000, Australia'],
            ],
            'photo' => null,
        ];
    }

    public static function photoUrl(?string $path): ?string
    {
        return filled($path) ? Storage::disk('public')->url($path) : null;
    }

    /** @param array<string, mixed> $fields Validated template fields. */
    public static function render(string $template, array $fields): string
    {
        $photo = self::TEMPLATES[$template]['photo'] ? self::photoUrl($fields['photo'] ?? null) : null;
        $image = fn (int $width, string $style = '') => $photo === null ? '' : '<img src="'.e($photo).'" alt="'.e((string) ($fields['name'] ?? '')).'" width="'.$width.'" style="display:block;width:'.$width.'px;max-width:100%;height:auto;border:0;'.$style.'">';

        return match ($template) {
            'photo' => self::table(
                ($photo ? '<td valign="top" style="padding:0 14px 0 0;border-right:1px solid #000000">'.$image(170).'</td>' : '')
                .'<td valign="top" style="padding:0 0 0 '.($photo ? 14 : 0).'px">'.self::details($fields).'</td>'
            ),
            'accent' => self::table(
                ($photo ? '<td valign="top" style="padding:0 14px 0 0">'.$image(110, 'border-radius:55px;').'</td>' : '')
                .'<td valign="top" style="padding:0 0 0 14px;border-left:4px solid '.self::RED.'">'.self::details($fields).'</td>'
            ),
            'stacked' => ($photo ? '<div style="margin:0 0 10px">'.$image(130, 'border-radius:8px;').'</div>' : '').self::details($fields),
            default => self::compact($fields),
        };
    }

    /** Custom signatures: only safe formatting survives, then gets inline styles. */
    public static function cleanRich(string $html): string
    {
        $clean = RichText::clean($html);

        // An empty paragraph needs a break, or mail apps drop the blank line.
        return str_replace(
            ['<p></p>', '<p>', '<img '],
            ['<p><br></p>', '<p style="margin:0 0 4px">', '<img style="max-width:100%;height:auto;border:0" '],
            $clean,
        );
    }

    private static function table(string $cells): string
    {
        return '<table role="presentation" cellpadding="0" cellspacing="0" border="0" style="border-collapse:collapse"><tr>'.$cells.'</tr></table>';
    }

    private static function line(string $html, string $style = ''): string
    {
        return '<div style="margin:0;font-size:13px;line-height:1.5;color:'.self::INK.';'.$style.'">'.$html.'</div>';
    }

    /** @param array<string, mixed> $f */
    private static function details(array $f): string
    {
        $value = fn (string $key) => trim((string) ($f[$key] ?? ''));
        $out = '';

        if ($value('name') !== '') {
            $out .= self::line('<strong>'.e($value('name')).'</strong>', 'font-size:18px;');
        }
        if ($value('job_title') !== '') {
            $out .= self::line(e($value('job_title')));
        }
        if ($value('company') !== '') {
            $out .= self::line('<strong>'.e($value('company')).'</strong>', 'font-size:20px;color:'.self::RED.';padding:10px 0 4px;');
        }

        $contact = array_filter([
            e($value('phones')),
            self::mail($value('email')),
            self::web($value('website')),
        ]);
        if ($contact !== []) {
            $out .= self::line('<strong>Contact:</strong>', 'font-size:15px;padding-top:6px;');
            $out .= implode('', array_map(fn (string $c) => self::line($c), $contact));
        }

        $locations = self::locations($f);
        if ($locations !== []) {
            $out .= self::line('<strong>Location:</strong>', 'font-size:15px;padding-top:6px;');
            $out .= implode('', array_map(fn (string $l) => self::line($l, 'font-size:12px;'), $locations));
        }

        return $out;
    }

    /** @param array<string, mixed> $f */
    private static function compact(array $f): string
    {
        $value = fn (string $key) => trim((string) ($f[$key] ?? ''));
        $join = fn (array $parts) => implode(' &nbsp;|&nbsp; ', array_filter($parts));

        $lines = [
            $join([$value('name') !== '' ? '<strong style="font-size:15px">'.e($value('name')).'</strong>' : '', e($value('job_title'))]),
            $value('company') !== '' ? '<strong style="color:'.self::RED.'">'.e($value('company')).'</strong>' : '',
            $join([e($value('phones')), self::mail($value('email')), self::web($value('website'))]),
            ...self::locations($f),
        ];

        return implode('', array_map(fn (string $l) => self::line($l), array_filter($lines)));
    }

    /**
     * @param  array<string, mixed>  $f
     * @return list<string>
     */
    private static function locations(array $f): array
    {
        $lines = [];

        foreach ((array) ($f['locations'] ?? []) as $location) {
            $label = trim((string) ($location['label'] ?? ''));
            $address = trim((string) ($location['address'] ?? ''));

            if ($address !== '') {
                $lines[] = ($label !== '' ? '<strong>'.e($label).':</strong> ' : '').e($address);
            }
        }

        return $lines;
    }

    private static function mail(string $email): string
    {
        return $email === '' ? '' : '<a href="mailto:'.e($email).'" style="color:'.self::INK.'">'.e($email).'</a>';
    }

    private static function web(string $website): string
    {
        if ($website === '') {
            return '';
        }

        $url = preg_match('~^https?://~i', $website) ? $website : 'https://'.$website;

        return '<a href="'.e($url).'" style="color:'.self::RED.'">'.e((string) preg_replace('~^https?://~i', '', $website)).'</a>';
    }
}
