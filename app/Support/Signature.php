<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * A user's signature picture for money receipts. It is re-encoded as a PNG
 * (so only a plain image is ever kept), stored privately and printed only
 * while the owner has it switched on.
 */
class Signature
{
    private const DISK = 'local';

    /** Students sign as the applicant; Accounts (and the Super Admin) sign as the manager who confirms. */
    public static function allowedFor(User $user): bool
    {
        return $user->student()->exists() || $user->isSuperAdmin() || $user->can('payments.confirm');
    }

    public static function exists(User $user): bool
    {
        return $user->signature_path !== null && Storage::disk(self::DISK)->exists($user->signature_path);
    }

    public static function store(User $user, UploadedFile $file, bool $removeBackground = false): void
    {
        $image = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        abort_if($image === false, 422);

        // Cap the size and keep transparency.
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, 600 / $width, 240 / $height);
        $target = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagefill($target, 0, 0, (int) imagecolorallocatealpha($target, 255, 255, 255, 127));
        imagecopyresampled($target, $image, 0, 0, 0, 0, imagesx($target), imagesy($target), $width, $height);

        if ($removeBackground) {
            self::removeBackground($target);
        }

        ob_start();
        imagepng($target);
        $png = (string) ob_get_clean();

        self::forget($user);
        $path = 'signatures/'.$user->id.'-'.bin2hex(random_bytes(6)).'.png';
        Storage::disk(self::DISK)->put($path, $png);

        $user->forceFill(['signature_path' => $path, 'signature_enabled' => true])->save();
    }

    /**
     * Turns the paper colour transparent and keeps only the ink, redrawn in a
     * dark blue-black. The paper brightness is read from the picture itself
     * (the 80th percentile, since ink covers a small part), so a grey or lightly
     * shadowed photo still works. Pixels that are already transparent stay so.
     * If the picture is already ink-only, or nothing would be left, it is kept
     * as it is.
     */
    private static function removeBackground(\GdImage $image): void
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $histogram = array_fill(0, 256, 0);
        $luma = [];
        $opacity = [];
        $opaque = 0;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $c = imagecolorat($image, $x, $y);
                $a = ($c >> 24) & 0x7F;
                $l = (int) round(0.299 * (($c >> 16) & 0xFF) + 0.587 * (($c >> 8) & 0xFF) + 0.114 * ($c & 0xFF));
                $luma[$y * $width + $x] = $l;
                $opacity[$y * $width + $x] = 1 - $a / 127;

                if ($a < 64) {
                    $histogram[$l]++;
                    $opaque++;
                }
            }
        }

        if ($opaque === 0) {
            return;
        }

        $paper = 255;
        $seen = 0;

        foreach ($histogram as $value => $count) {
            $seen += $count;

            if ($seen >= $opaque * 0.8) {
                $paper = $value;
                break;
            }
        }

        // Paper this dark means the picture is already ink on transparency.
        if ($paper < 140) {
            return;
        }

        $light = $paper * 0.88;
        $dark = $paper * 0.45;
        $alphas = [];
        $inked = 0;

        foreach ($luma as $i => $l) {
            $ink = max(0.0, min(1.0, ($light - $l) / ($light - $dark))) * $opacity[$i];
            $alphas[$i] = $ink;

            if ($ink > 0.5) {
                $inked++;
            }
        }

        if ($inked < 30) {
            return;
        }

        imagealphablending($image, false);
        imagesavealpha($image, true);

        foreach ($alphas as $i => $ink) {
            $color = (int) imagecolorallocatealpha($image, 15, 23, 42, min(127, max(0, (int) round((1 - $ink) * 127))));
            imagesetpixel($image, $i % $width, intdiv($i, $width), $color);
        }
    }

    public static function remove(User $user): void
    {
        self::forget($user);
        $user->forceFill(['signature_path' => null, 'signature_enabled' => false])->save();
    }

    public static function bytes(User $user): ?string
    {
        return self::exists($user) ? Storage::disk(self::DISK)->get((string) $user->signature_path) : null;
    }

    /** The picture to print, or null while the owner has none or has switched it off. */
    public static function dataUri(?User $user): ?string
    {
        if ($user === null || ! $user->signature_enabled || ! ($bytes = self::bytes($user))) {
            return null;
        }

        return 'data:image/png;base64,'.base64_encode($bytes);
    }

    /** @return array{allowed: bool, has: bool, enabled: bool, url: string|null} */
    public static function forPage(User $user): array
    {
        $has = self::exists($user);

        return [
            'allowed' => self::allowedFor($user),
            'has' => $has,
            'enabled' => $has && $user->signature_enabled,
            'url' => $has ? route('signature.show', ['v' => md5((string) $user->signature_path)], false) : null,
        ];
    }

    private static function forget(User $user): void
    {
        if ($user->signature_path !== null) {
            Storage::disk(self::DISK)->delete($user->signature_path);
        }
    }
}
