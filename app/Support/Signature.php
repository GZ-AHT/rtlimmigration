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

    public static function store(User $user, UploadedFile $file): void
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

        ob_start();
        imagepng($target);
        $png = (string) ob_get_clean();

        self::forget($user);
        $path = 'signatures/'.$user->id.'-'.bin2hex(random_bytes(6)).'.png';
        Storage::disk(self::DISK)->put($path, $png);

        $user->forceFill(['signature_path' => $path, 'signature_enabled' => true])->save();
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
